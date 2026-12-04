<?php
namespace App\Http\Controllers;

use App\Models\{Account, Provider, ProviderEntry};
use App\Services\ProviderService;
use Illuminate\Http\Request;

class ProviderController extends Controller
{
    public function show(Request $r, Provider $provider)
    {
        $q = ProviderEntry::with('transaction')->where('provider_id', $provider->id);
        if ($r->filled('from')) $q->where('date', '>=', $r->from);
        if ($r->filled('to')) $q->where('date', '<=', $r->to);
        $e = ProviderEntry::where('provider_id', $provider->id);
        return view('providers.show', ['p' => $provider, 'rows' => $q->orderByDesc('id')->paginate(40)->withQueryString(),
            'recharged' => (float) (clone $e)->where('type', 'recharge')->sum('amount'),
            'used' => (float) (clone $e)->where('type', 'deduction')->where('reversed', false)->sum('amount'),
            'commission' => (float) \App\Models\Transaction::valid()->where('provider_id', $provider->id)->sum('commission'),
            'accounts' => Account::where('is_active', 1)->get()]);
    }

    public function recharge(Request $r, Provider $provider)
    {
        $d = $r->validate(['amount' => 'required|numeric|min:0.01', 'account_id' => 'required|exists:accounts,id', 'date' => 'required|date', 'note' => 'nullable|string|max:200']);
        return $this->attempt(function () use ($provider, $d) {
            $a = Account::findOrFail($d['account_id']);
            if ((float) $a->current_balance < (float) $d['amount']) throw new \RuntimeException("Insufficient balance in {$a->name}.");
            ProviderService::recharge($provider, $d['amount'], $d['account_id'], $d['date'], $d['note'] ?? null);
        }, 'Wallet recharged.');
    }

    public function adjust(Request $r, Provider $provider)
    {
        $d = $r->validate(['direction' => 'required|in:credit,debit', 'amount' => 'required|numeric|min:0.01', 'note' => 'required|string|max:200']);
        ProviderService::post($provider, $d['direction'], 'adjustment', $d['amount'], null, $d['note']);
        return back()->with('ok', 'Adjustment posted.');
    }
}
