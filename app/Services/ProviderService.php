<?php
namespace App\Services;

use App\Models\{Provider, ProviderEntry, Transaction};
use Illuminate\Support\Facades\DB;

class ProviderService
{
    public static function post(Provider $p, string $dir, string $type, float $amt, ?int $txId = null, ?string $note = null, ?int $accountId = null, $date = null): ?ProviderEntry
    {
        $amt = round($amt, 2);
        if ($amt <= 0) return null;
        return DB::transaction(function () use ($p, $dir, $type, $amt, $txId, $note, $accountId, $date) {
            $p = Provider::withTrashed()->lockForUpdate()->find($p->id);
            $p->wallet_balance = round((float) $p->wallet_balance + ($dir === 'credit' ? $amt : -$amt), 2);
            $p->saveQuietly();
            return ProviderEntry::create(['provider_id' => $p->id, 'date' => $date ?: now()->toDateString(), 'direction' => $dir,
                'type' => $type, 'amount' => $amt, 'balance_after' => $p->wallet_balance, 'transaction_id' => $txId,
                'account_id' => $accountId, 'note' => $note, 'user_id' => auth()->id()]);
        });
    }

    /** Wallet recharge: money leaves a business account and enters the provider wallet (not an expense). */
    public static function recharge(Provider $p, float $amt, int $accountId, $date, ?string $note): void
    {
        DB::transaction(function () use ($p, $amt, $accountId, $date, $note) {
            $e = self::post($p, 'credit', 'recharge', $amt, null, $note, $accountId, $date);
            Ledger::post($accountId, 'debit', $amt, "Wallet recharge: {$p->name}", $e, $date);
        });
    }

    /** Provider-side cost of a transaction = portal fee + service cost. */
    public static function deduct(Transaction $t): void
    {
        if (!$t->provider_id || !$t->isValid()) return;
        $amt = (float) $t->portal_fee + (float) $t->service_cost;
        if ($amt > 0) self::post(Provider::withTrashed()->find($t->provider_id), 'debit', 'deduction', $amt, $t->id, "Receipt {$t->receipt_no}", null, $t->date);
    }

    public static function reverse(Transaction $t): void
    {
        foreach (ProviderEntry::where('transaction_id', $t->id)->where('type', 'deduction')->where('reversed', false)->get() as $e) {
            self::post(Provider::withTrashed()->find($e->provider_id), 'credit', 'refund', (float) $e->amount, $t->id, "Reversal {$t->receipt_no}", null, now()->toDateString())?->update(['reversed' => true]);
            $e->update(['reversed' => true]);
        }
    }
}
