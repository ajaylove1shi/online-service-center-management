<?php
namespace App\Http\Controllers;

use App\Models\{Account, Customer, Payment};
use App\Services\PaymentService;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function show(Customer $customer)
    {
        $c = $customer;
        $rows = collect();
        foreach ($c->transactions()->get() as $t) {
            $rows->push(['date' => $t->date, 'sort' => $t->id, 'desc' => "Bill {$t->receipt_no} - " . ($t->service->name ?? ''), 'debit' => (float) $t->total, 'credit' => 0, 'url' => route('transactions.show', $t)]);
            if (!$t->isValid()) $rows->push(['date' => $t->cancelled_at ?: $t->date, 'sort' => $t->id + 0.5, 'desc' => "{$t->receipt_no} {$t->status}", 'debit' => 0, 'credit' => (float) $t->total, 'url' => null]);
        }
        foreach ($c->payments()->whereIn('type', ['payment', 'advance_deposit', 'refund'])->get() as $p) {
            $label = ['payment' => 'Payment received', 'advance_deposit' => 'Advance deposit', 'refund' => 'Refund paid'][$p->type];
            $rows->push(['date' => $p->date, 'sort' => $p->id + 0.7, 'desc' => $label . ($p->note ? " ({$p->note})" : ''), 'debit' => $p->type === 'refund' ? (float) $p->amount : 0, 'credit' => $p->type === 'refund' ? 0 : (float) $p->amount, 'url' => null]);
        }
        $bal = 0;
        $rows = $rows->sortBy([['date', 'asc'], ['sort', 'asc']])->values()->map(function ($r) use (&$bal) { $bal = round($bal + $r['debit'] - $r['credit'], 2); $r['balance'] = $bal; return $r; });
        return view('customers.show', [
            'c' => $c, 'ledger' => $rows, 'outstanding' => $c->outstanding(),
            'spent' => (float) $c->transactions()->valid()->sum('total'),
            'received' => (float) $c->payments()->where('type', 'payment')->sum('amount') + (float) $c->payments()->where('type', 'advance_use')->sum('amount'),
            'dues' => $c->transactions()->valid()->where('due', '>', 0)->orderBy('date')->get(),
            'recent' => $c->transactions()->with('service')->latest('id')->limit(15)->get(),
            'accounts' => Account::where('is_active', 1)->get(), 'attachments' => $c->attachments()->latest()->get(),
        ]);
    }

    public function collect(Request $r, Customer $customer)
    {
        $d = $r->validate(['amount' => 'required|numeric|min:0.01', 'account_id' => 'required|exists:accounts,id', 'date' => 'nullable|date', 'reference' => 'nullable|string|max:100']);
        return $this->attempt(fn() => PaymentService::collectDues($customer, $d['amount'], $d['account_id'], $d['reference'] ?? null, $d['date'] ?? now()->toDateString()), 'Payment collected and adjusted against dues.');
    }

    public function advance(Request $r, Customer $customer)
    {
        $d = $r->validate(['amount' => 'required|numeric|min:0.01', 'account_id' => 'required|exists:accounts,id', 'date' => 'nullable|date', 'reference' => 'nullable|string|max:100']);
        return $this->attempt(fn() => PaymentService::deposit($customer, $d['amount'], $d['account_id'], $d['reference'] ?? null, $d['date'] ?? now()->toDateString()), 'Advance deposit recorded.');
    }

    public function attach(Request $r, Customer $customer)
    {
        $r->validate(['files.*' => 'required|file|max:8192']);
        $this->store_files($r, 'files', $customer);
        return back()->with('ok', 'Documents uploaded.');
    }

    public function note(Request $r, Customer $customer)
    {
        $customer->update($r->validate(['notes' => 'nullable|string']));
        return back()->with('ok', 'Note saved.');
    }
}
