<?php
namespace App\Http\Controllers;

use App\Models\{Account, AccountEntry, Transfer};
use App\Services\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function show(Request $r, Account $account)
    {
        $q = AccountEntry::with('user')->where('account_id', $account->id);
        if ($r->filled('from')) $q->where('date', '>=', $r->from);
        if ($r->filled('to')) $q->where('date', '<=', $r->to);
        $cr = (float) (clone $q)->where('direction', 'credit')->sum('amount');
        $dr = (float) (clone $q)->where('direction', 'debit')->sum('amount');
        $rows = $q->orderByDesc('date')->orderByDesc('id')->paginate(40)->withQueryString();
        return view('accounts.show', ['a' => $account, 'rows' => $rows, 'cr' => $cr, 'dr' => $dr,
            'totalCr' => (float) AccountEntry::where('account_id', $account->id)->where('direction', 'credit')->sum('amount'),
            'totalDr' => (float) AccountEntry::where('account_id', $account->id)->where('direction', 'debit')->sum('amount')]);
    }

    public function transferForm()
    {
        return view('accounts.transfer', ['accounts' => Account::where('is_active', 1)->orderBy('type')->get(), 'recent' => Transfer::with(['from', 'to'])->latest('id')->limit(15)->get()]);
    }

    public function transfer(Request $r)
    {
        $d = $r->validate(['from_account_id' => 'required|exists:accounts,id|different:to_account_id', 'to_account_id' => 'required|exists:accounts,id',
            'amount' => 'required|numeric|min:0.01', 'date' => 'required|date', 'note' => 'nullable|string|max:200']);
        return $this->attempt(function () use ($d) {
            DB::transaction(function () use ($d) {
                $from = Account::findOrFail($d['from_account_id']);
                if ((float) $from->current_balance < (float) $d['amount']) throw new \RuntimeException("Insufficient balance in {$from->name} (₹{$from->current_balance}).");
                $t = Transfer::create($d + ['user_id' => auth()->id()]);
                $to = Account::findOrFail($d['to_account_id']);
                Ledger::post($from->id, 'debit', $d['amount'], "Transfer to {$to->name}" . ($d['note'] ? " - {$d['note']}" : ''), $t, $d['date']);
                Ledger::post($to->id, 'credit', $d['amount'], "Transfer from {$from->name}" . ($d['note'] ? " - {$d['note']}" : ''), $t, $d['date']);
            });
        }, 'Transfer completed.');
    }

    /** Manual entries: owner capital, owner drawing, bank deposit/withdrawal against outside parties, corrections. */
    public function manual(Request $r)
    {
        $d = $r->validate(['account_id' => 'required|exists:accounts,id', 'direction' => 'required|in:credit,debit', 'amount' => 'required|numeric|min:0.01',
            'date' => 'required|date', 'reason' => 'required|string|max:200']);
        return $this->attempt(function () use ($d) {
            Ledger::post($d['account_id'], $d['direction'], $d['amount'], 'Manual: ' . $d['reason'], null, $d['date']);
            \App\Models\ActivityLog::note("Manual {$d['direction']} of ₹{$d['amount']} on account #{$d['account_id']}: {$d['reason']}");
        }, 'Entry recorded.');
    }
}
