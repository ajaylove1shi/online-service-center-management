<?php
namespace App\Http\Controllers;

use App\Models\{ActivityLog, Setting};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};

class SettingsController extends Controller
{
    const KEYS = ['business_name', 'business_address', 'business_phone', 'business_email', 'business_gstin', 'receipt_prefix', 'receipt_footer', 'receipt_paper',
        'receipt_terms', 'gst_enabled', 'gst_percent', 'fy_start_month', 'show_portal_fee_on_receipt'];

    public function index() { return view('settings.index', ['backups' => collect(Storage::files('backups'))->sortDesc()->values()]); }

    public function save(Request $r)
    {
        $r->validate(['business_name' => 'required|string|max:150', 'logo' => 'nullable|image|max:2048', 'gst_percent' => 'nullable|numeric|min:0|max:100',
            'receipt_paper' => 'nullable|in:a4,a5,thermal', 'fy_start_month' => 'nullable|integer|min:1|max:12']);
        foreach (self::KEYS as $k) if ($k !== 'gst_enabled' && $k !== 'show_portal_fee_on_receipt') Setting::put($k, $r->input($k));
        Setting::put('gst_enabled', $r->boolean('gst_enabled') ? '1' : '0');
        Setting::put('show_portal_fee_on_receipt', $r->boolean('show_portal_fee_on_receipt') ? '1' : '0');
        if ($r->hasFile('logo')) Setting::put('business_logo', $r->file('logo')->store('branding', 'public'));
        ActivityLog::note('Settings updated');
        return back()->with('ok', 'Settings saved.');
    }

    protected function driver(): string { return config('database.default'); }

    protected function makeBackup(): string
    {
        Storage::makeDirectory('backups');
        $name = 'backup-' . now()->format('Ymd-His');
        if ($this->driver() === 'sqlite') {
            $src = config('database.connections.sqlite.database');
            $file = "$name.sqlite";
            copy($src, Storage::path("backups/$file"));
        } else {
            $c = config('database.connections.' . $this->driver());
            $file = "$name.sql";
            $cmd = sprintf('mysqldump -h%s -P%s -u%s %s %s > %s 2>&1', escapeshellarg($c['host']), escapeshellarg($c['port']), escapeshellarg($c['username']),
                $c['password'] !== '' ? '-p' . escapeshellarg($c['password']) : '', escapeshellarg($c['database']), escapeshellarg(Storage::path("backups/$file")));
            exec($cmd, $out, $code);
            if ($code !== 0) { @unlink(Storage::path("backups/$file")); throw new \RuntimeException('mysqldump failed. Make sure mysqldump is installed and on PATH.'); }
        }
        return "backups/$file";
    }

    public function backup()
    {
        try { $path = $this->makeBackup(); } catch (\RuntimeException $e) { return back()->with('err', $e->getMessage()); }
        ActivityLog::note('Backup created: ' . basename($path));
        return Storage::download($path);
    }

    public function download(string $file)
    {
        abort_unless(Storage::exists('backups/' . basename($file)), 404);
        return Storage::download('backups/' . basename($file));
    }

    public function restore(Request $r)
    {
        $r->validate(['file' => 'required|file', 'confirm' => 'accepted']);
        try {
            $this->makeBackup(); // safety copy of current data
            $tmp = $r->file('file')->getRealPath();
            if ($this->driver() === 'sqlite') {
                $h = file_get_contents($tmp, false, null, 0, 15);
                if ($h !== 'SQLite format 3') throw new \RuntimeException('That is not a valid SQLite backup file.');
                DB::disconnect();
                copy($tmp, config('database.connections.sqlite.database'));
            } else {
                $c = config('database.connections.' . $this->driver());
                $cmd = sprintf('mysql -h%s -P%s -u%s %s %s < %s 2>&1', escapeshellarg($c['host']), escapeshellarg($c['port']), escapeshellarg($c['username']),
                    $c['password'] !== '' ? '-p' . escapeshellarg($c['password']) : '', escapeshellarg($c['database']), escapeshellarg($tmp));
                exec($cmd, $out, $code);
                if ($code !== 0) throw new \RuntimeException('Restore failed: ' . implode(' ', $out));
            }
        } catch (\RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }
        return redirect()->route('settings.index')->with('ok', 'Database restored. A safety copy of the previous data was saved in the backups list.');
    }
}
