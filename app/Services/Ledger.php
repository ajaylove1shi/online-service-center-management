<?php
namespace App\Services;

use App\Models\{Account, AccountEntry, DailyClosing};
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Single gateway for every movement of money in/out of a business account.
 * Entries are never edited or deleted - corrections are posted as reversing entries.
 */
class Ledger
{
    public static function post(int $accountId, string $dir, float $amt, string $desc, ?Model $src = null, $date = null, bool $checkClosed = true): ?AccountEntry
    {
        $amt = round($amt, 2);
        if ($amt <= 0) return null;
        $date = Carbon::parse($date ?: now())->toDateString();
        if ($checkClosed && DailyClosing::where('date', $date)->exists()) {
            throw new \RuntimeException("The day $date is already closed. Ask an admin to reopen it first.");
        }
        return DB::transaction(function () use ($accountId, $dir, $amt, $desc, $src, $date) {
            $a = Account::lockForUpdate()->findOrFail($accountId);
            $a->current_balance = round((float) $a->current_balance + ($dir === 'credit' ? $amt : -$amt), 2);
            $a->saveQuietly();
            return AccountEntry::create([
                'account_id' => $a->id, 'date' => $date, 'direction' => $dir, 'amount' => $amt,
                'balance_after' => $a->current_balance, 'source_type' => $src ? get_class($src) : null,
                'source_id' => $src?->getKey(), 'description' => $desc, 'user_id' => auth()->id(),
            ]);
        });
    }

    /** Post opposite entries for every un-reversed entry of a source record. */
    public static function reverse(Model $src, string $why = 'Reversal'): void
    {
        $entries = AccountEntry::where('source_type', get_class($src))->where('source_id', $src->getKey())->where('reversed', false)->get();
        foreach ($entries as $e) {
            $r = self::post($e->account_id, $e->direction === 'credit' ? 'debit' : 'credit', (float) $e->amount, "$why (reversal of #{$e->id})", $src, null, false);
            $e->update(['reversed' => true]);
            $r?->update(['reversed' => true]);
        }
    }
}
