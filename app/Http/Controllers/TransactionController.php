<?php
namespace App\Http\Controllers;

use App\Models\{Account, ActivityLog, Attachment, Customer, Provider, Service, Transaction, User};
use App\Services\{PaymentService, ProviderService, TxService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TransactionController extends Controller
{
    const STATUSES = ['pending', 'processing', 'completed', 'failed', 'cancelled'];

    public function index(Request $r)
    {
        $q = Transaction::with(['customer', 'service', 'user']);
        if ($s = trim((string) $r->q)) $q->where(function ($w) use ($s) {
            $w->where('receipt_no', 'like', "%$s%")->orWhere('reference_no', 'like', "%$s%")->orWhere('walk_in_name', 'like', "%$s%")->orWhere('walk_in_mobile', 'like', "%$s%")
              ->orWhereHas('customer', fn($c) => $c->where('name', 'like', "%$s%")->orWhere('mobile', 'like', "%$s%")->orWhere('code', 'like', "%$s%"));
        });
        foreach (['status', 'service_id', 'user_id', 'customer_id'] as $f) if ($r->filled($f)) $q->where($f, $r->$f);
        if ($r->filled('from')) $q->where('date', '>=', $r->from);
        if ($r->filled('to')) $q->where('date', '<=', $r->to);
        if ($r->boolean('pending')) $q->valid()->where('due', '>', 0);
        $sum = (clone $q)->valid()->selectRaw('count(*) n, coalesce(sum(total),0) total, coalesce(sum(paid),0) paid, coalesce(sum(due),0) due, coalesce(sum(profit),0) profit')->first();
        $sort = in_array($r->sort, ['date', 'total', 'due', 'receipt_no', 'status']) ? $r->sort : 'id';
        $rows = $q->orderBy($sort, $r->dir === 'asc' ? 'asc' : 'desc')->paginate(25)->withQueryString();
        return view('transactions.index', ['rows' => $rows, 'sum' => $sum, 'services' => Service::orderBy('name')->pluck('name', 'id'),
            'users' => User::orderBy('name')->pluck('name', 'id'), 'statuses' => self::STATUSES]);
    }

    protected function formData(?Transaction $t = null): array
    {
        return [
            't' => $t,
            'services' => Service::with('category')->where('is_active', 1)->orderBy('name')->get(),
            'accounts' => Account::where('is_active', 1)->orderBy('type')->get(),
            'providers' => Provider::where('is_active', 1)->pluck('name', 'id'),
            'statuses' => ['pending', 'processing', 'completed', 'failed'],
        ];
    }

    public function create(Request $r)
    {
        return view('transactions.form', $this->formData() + ['customer' => $r->filled('customer') ? Customer::find($r->customer) : null]);
    }

    protected function rules(): array
    {
        $n = 'nullable|numeric|min:0';
        return ['date' => 'required|date', 'customer_id' => 'nullable|exists:customers,id', 'walk_in_name' => 'nullable|string|max:150', 'walk_in_mobile' => 'nullable|string|max:20',
            'service_id' => 'required|exists:services,id', 'quantity' => 'required|integer|min:1', 'service_charge' => 'required|numeric|min:0',
            'portal_fee' => $n, 'additional_charge' => $n, 'discount' => $n, 'service_cost' => $n, 'commission' => $n,
            'status' => 'required|in:pending,processing,completed,failed', 'due_date' => 'nullable|date', 'reference_no' => 'nullable|string|max:100',
            'remarks' => 'nullable|string', 'extra' => 'nullable|array', 'provider_id' => 'nullable|exists:providers,id', 'apply_gst' => 'nullable|boolean',
            'paid_amount' => $n, 'account_id' => 'nullable|exists:accounts,id', 'use_advance' => 'nullable|boolean', 'payment_ref' => 'nullable|string|max:100',
            'files.*' => 'nullable|file|max:8192'];
    }

    public function store(Request $r)
    {
        $d = $r->validate($this->rules());
        try {
            $t = TxService::create($d, auth()->id());
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('err', $e->getMessage());
        }
        $this->store_files($r, 'files', $t);
        return redirect()->route('transactions.show', $t)->with('ok', "Transaction {$t->receipt_no} created.");
    }

    public function show(Transaction $transaction)
    {
        $transaction->load(['customer', 'service.category', 'provider', 'user', 'payments.account', 'attachments']);
        return view('transactions.show', ['t' => $transaction, 'accounts' => Account::where('is_active', 1)->get(), 'statuses' => self::STATUSES]);
    }

    public function edit(Transaction $transaction)
    {
        abort_unless($transaction->isValid(), 422, 'Cancelled / failed transactions cannot be edited.');
        return view('transactions.form', $this->formData($transaction) + ['customer' => $transaction->customer]);
    }

    public function update(Request $r, Transaction $transaction)
    {
        $rules = $this->rules();
        unset($rules['paid_amount'], $rules['account_id'], $rules['use_advance'], $rules['payment_ref']);
        $d = $r->validate($rules);
        try {
            TxService::update($transaction, $d);
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('err', $e->getMessage());
        }
        $this->store_files($r, 'files', $transaction);
        return redirect()->route('transactions.show', $transaction)->with('ok', 'Transaction updated.');
    }

    public function destroy(Transaction $transaction)
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        if ($transaction->isValid() && $transaction->payments()->exists()) return back()->with('err', 'Cancel the transaction (with refund) before deleting it.');
        if ($transaction->isValid()) ProviderService::reverse($transaction);
        $transaction->delete();
        return redirect()->route('transactions.index')->with('ok', 'Transaction deleted.');
    }

    public function pay(Request $r, Transaction $transaction)
    {
        $d = $r->validate(['amount' => 'required|numeric|min:0.01', 'account_id' => 'required|exists:accounts,id', 'date' => 'nullable|date', 'reference' => 'nullable|string|max:100', 'note' => 'nullable|string|max:200']);
        return $this->attempt(fn() => PaymentService::receive($transaction, $d['amount'], $d['account_id'], $d['reference'] ?? null, $d['date'] ?? null, $d['note'] ?? null), 'Payment recorded.');
    }

    public function useAdvance(Transaction $transaction)
    {
        return $this->attempt(fn() => PaymentService::useAdvance($transaction, (float) $transaction->due), 'Advance balance applied.');
    }

    public function status(Request $r, Transaction $transaction)
    {
        $d = $r->validate(['status' => 'required|in:pending,processing,completed', 'reference_no' => 'nullable|string|max:100']);
        abort_unless($transaction->isValid(), 422);
        $transaction->update(['status' => $d['status']] + (($d['reference_no'] ?? null) ? ['reference_no' => $d['reference_no']] : []));
        return back()->with('ok', 'Status updated.');
    }

    public function cancel(Request $r, Transaction $transaction)
    {
        $d = $r->validate(['status' => 'required|in:cancelled,failed', 'reason' => 'required|string|max:200', 'refund_to' => 'nullable|string']);
        return $this->attempt(fn() => PaymentService::cancel($transaction, $d['status'], $d['reason'], $d['refund_to'] ?? ''), 'Transaction ' . $d['status'] . '; balances adjusted.');
    }

    public function refund(Request $r, Transaction $transaction)
    {
        $d = $r->validate(['amount' => 'required|numeric|min:0.01', 'reason' => 'required|string|max:200', 'refund_to' => 'required|string']);
        return $this->attempt(fn() => PaymentService::refund($transaction, $d['amount'], $d['refund_to'], $d['reason']), 'Refund processed.');
    }

    public function receipt(Request $r, Transaction $transaction)
    {
        $transaction->load(['customer', 'service.category', 'user', 'payments.account']);
        if ($r->boolean('duplicate')) ActivityLog::note("Duplicate receipt printed for {$transaction->receipt_no}", $transaction);
        return view('transactions.receipt', ['t' => $transaction, 'duplicate' => $r->boolean('duplicate')]);
    }

    public function removeAttachment(Attachment $attachment)
    {
        Storage::disk('public')->delete($attachment->path);
        $attachment->delete();
        return back()->with('ok', 'Attachment removed.');
    }

    public function attach(Request $r, Transaction $transaction)
    {
        $r->validate(['files.*' => 'required|file|max:8192']);
        $this->store_files($r, 'files', $transaction);
        return back()->with('ok', 'Files uploaded.');
    }

    public function bulk(Request $r)
    {
        $r->validate(['ids' => 'required|array', 'status' => 'required|in:pending,processing,completed']);
        Transaction::valid()->whereIn('id', $r->ids)->get()->each->update(['status' => $r->status]);
        return back()->with('ok', 'Status updated for selected transactions.');
    }
}
