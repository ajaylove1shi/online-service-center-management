<?php
namespace App\Http\Controllers;

use App\Models\StockMovement;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Hash};
use Illuminate\Validation\Rule;

/** Config-driven CRUD for master data (see config/resources.php). */
class ResourceController extends Controller
{
    protected function cfg(string $res): array
    {
        $c = config("resources.$res");
        abort_unless($c, 404);
        abort_unless(empty($c['perm']) || auth()->user()->hasPerm($c['perm']), 403);
        return $c;
    }

    protected function options(array $c): array
    {
        $o = [];
        foreach ($c['fields'] as $f) {
            if (!empty($f['model'])) [$m, $col] = $f['model'];
            if (!empty($f['model'])) $o[$f['name']] = $m::orderBy($col)->pluck($col, 'id')->all();
            elseif (!empty($f['options'])) $o[$f['name']] = $f['options'];
        }
        return $o;
    }

    public function index(Request $r, string $res)
    {
        $c = $this->cfg($res);
        $m = $c['model'];
        $q = $m::query()->with($c['with'] ?? []);
        if ($s = trim((string) $r->q)) $q->where(function ($w) use ($c, $s) {
            foreach ($c['search'] ?? [] as $f) $w->orWhere($f, 'like', "%$s%");
        });
        if ($r->filled('active') && in_array($res, ['customers', 'services', 'products', 'providers', 'accounts'])) $q->where('is_active', (int) $r->active);
        $sort = in_array($r->sort, array_column($c['columns'], 1)) ? $r->sort : ($c['sort'] ?? 'id');
        $dir = in_array($r->dir, ['asc', 'desc']) ? $r->dir : ($c['dir'] ?? 'desc');
        $rows = $q->orderBy($sort, $dir)->paginate(20)->withQueryString();
        return view('resource.index', compact('res', 'c', 'rows', 'sort', 'dir'));
    }

    public function create(string $res)
    {
        $c = $this->cfg($res);
        abort_if($c['readonly'] ?? false, 403);
        return view('resource.form', ['res' => $res, 'c' => $c, 'row' => null, 'opts' => $this->options($c)]);
    }

    public function edit(string $res, int $id)
    {
        $c = $this->cfg($res);
        abort_if($c['readonly'] ?? false, 403);
        return view('resource.form', ['res' => $res, 'c' => $c, 'row' => $c['model']::findOrFail($id), 'opts' => $this->options($c)]);
    }

    protected function data(Request $r, array $c, ?int $id): array
    {
        $rules = [];
        $soft = in_array(SoftDeletes::class, class_uses_recursive($c['model']));
        foreach ($c['fields'] as $f) {
            if ($id && !empty($f['create_only'])) continue;
            $type = $f['type'] ?? 'text';
            if ($type === 'checkbox') { $r->merge([$f['name'] => $r->boolean($f['name']) ? 1 : 0]); continue; }
            if ($type === 'password') { $rules['password'] = $id ? 'nullable|min:6' : 'required|min:6'; continue; }
            $rule = explode('|', $f['rules'] ?? 'nullable');
            if (!empty($f['unique'])) {
                $u = Rule::unique($f['unique'][0], $f['unique'][1])->ignore($id);
                $rule[] = $soft ? $u->withoutTrashed() : $u;
            }
            $rules[$f['name']] = $rule;
            if ($type === 'perms') $rules[$f['name'] . '.*'] = 'string';
        }
        $d = $r->validate($rules);
        foreach ($c['fields'] as $f) {
            $n = $f['name'];
            if (($f['type'] ?? '') === 'checkbox' && !($id && !empty($f['create_only']))) $d[$n] = (int) $r->$n;
            if (($f['type'] ?? '') === 'file') { unset($d[$n]); if ($r->hasFile($n)) $d[$n] = $r->file($n)->store('attachments', 'public'); }
            if (($f['type'] ?? '') === 'password' && empty($d['password'])) unset($d['password']);
            if (($f['type'] ?? '') === 'perms') $d[$n] = $r->$n ?: null;
        }
        return $d;
    }

    public function store(Request $r, string $res)
    {
        $c = $this->cfg($res);
        abort_if($c['readonly'] ?? false, 403);
        $d = $this->data($r, $c, null);
        try {
            DB::transaction(function () use ($c, $d, $res) {
                $row = $c['model']::create($d);
                if ($res === 'products' && (float) ($d['stock'] ?? 0) > 0) {
                    StockMovement::create(['product_id' => $row->id, 'type' => 'in', 'qty' => $d['stock'], 'date' => now()->toDateString(), 'note' => 'Opening stock', 'user_id' => auth()->id()]);
                }
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('err', $e->getMessage());
        }
        return redirect()->route('res.index', $res)->with('ok', $c['single'] . ' created.');
    }

    public function update(Request $r, string $res, int $id)
    {
        $c = $this->cfg($res);
        abort_if($c['readonly'] ?? false, 403);
        $row = $c['model']::findOrFail($id);
        $d = $this->data($r, $c, $id);
        try {
            DB::transaction(fn() => $row->update($d));
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('err', $e->getMessage());
        }
        return redirect()->route('res.index', $res)->with('ok', $c['single'] . ' updated.');
    }

    public function destroy(string $res, int $id)
    {
        $c = $this->cfg($res);
        abort_if($c['readonly'] ?? false, 403);
        $row = $c['model']::findOrFail($id);
        if ($res === 'employees' && $row->id === auth()->id()) return back()->with('err', 'You cannot delete your own account.');
        try {
            DB::transaction(fn() => $row->delete());
        } catch (\Throwable $e) {
            return back()->with('err', 'Cannot delete: ' . $e->getMessage());
        }
        return back()->with('ok', $c['single'] . ' deleted' . (in_array(SoftDeletes::class, class_uses_recursive($c['model'])) ? ' (can be restored from Trash).' : '.'));
    }

    public function bulk(Request $r, string $res)
    {
        $c = $this->cfg($res);
        abort_if($c['readonly'] ?? false, 403);
        $r->validate(['ids' => 'required|array', 'action' => 'required|in:delete,activate,deactivate']);
        $rows = $c['model']::whereIn('id', $r->ids)->get();
        foreach ($rows as $row) {
            if ($r->action === 'delete' && !($res === 'employees' && $row->id === auth()->id())) $row->delete();
            if ($r->action === 'activate') $row->update(['is_active' => 1]);
            if ($r->action === 'deactivate' && !($res === 'employees' && $row->id === auth()->id())) $row->update(['is_active' => 0]);
        }
        return back()->with('ok', 'Bulk action applied to ' . $rows->count() . ' record(s).');
    }

    /** Trash / data recovery for soft-deleted master data. */
    public function trash(string $res)
    {
        $c = $this->cfg($res);
        abort_unless(in_array(SoftDeletes::class, class_uses_recursive($c['model'])), 404);
        $rows = $c['model']::onlyTrashed()->latest('deleted_at')->paginate(30);
        return view('resource.trash', compact('res', 'c', 'rows'));
    }

    public function restore(string $res, int $id)
    {
        $c = $this->cfg($res);
        $c['model']::onlyTrashed()->findOrFail($id)->restore();
        return back()->with('ok', 'Record restored.');
    }
}
