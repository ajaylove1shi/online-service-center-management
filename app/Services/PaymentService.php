<?php
namespace App\Services;

use App\Models\{Account, ActivityLog, Customer, Payment, Transaction};
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public static function receive(Transaction $t, float $amt, int $accountId, ?string $ref = null, $date = null, ?string $note = null): void
    {
        DB::transaction(function () use ($t, $amt, $accountId, $ref, $date, $note) {
            $t->refresh();
            $amt = round($amt, 2);
            if ($amt <= 0) return;
            if (!$t->isValid()) throw new \RuntimeException('Cannot take payment on a cancelled or failed transaction.');
            $date = $date ?: now()->toDateString();
            $acc = Account::findOrFail($accountId);
            $apply = min($amt, (float) $t->due);
            $excess = round($amt - $apply, 2);
            if ($excess > 0 && !$t->customer_id) throw new \RuntimeException('Amount exceeds the pending amount (walk-in customers cannot hold an advance).');
            if ($apply > 0) {
                $p = Payment::create(['transaction_id' => $t->id, 'customer_id' => $t->customer_id, 'account_id' => $accountId, 'type' => 'payment',
                    'method' => $acc->type, 'amount' => $apply, 'date' => $date, 'reference' => $ref, 'note' => $note, 'user_id' => auth()->id()]);
                Ledger::post($accountId, 'credit', $apply, "Payment for {$t->receipt_no}", $p, $date);
            }
            $t->recalc();
            if ($excess > 0) self::deposit($t->customer, $excess, $accountId, $ref, $date, "Excess payment on {$t->receipt_no}");
        });
    }

    public static function deposit(Customer $c, float $amt, int $accountId, ?string $ref = null, $date = null, ?string $note = null): void
    {
        DB::transaction(function () use ($c, $amt, $accountId, $ref, $date, $note) {
            $amt = round($amt, 2);
            if ($amt <= 0) return;
            $date = $date ?: now()->toDateString();
            $acc = Account::findOrFail($accountId);
            $p = Payment::create(['customer_id' => $c->id, 'account_id' => $accountId, 'type' => 'advance_deposit', 'method' => $acc->type,
                'amount' => $amt, 'date' => $date, 'reference' => $ref, 'note' => $note ?: 'Advance deposit', 'user_id' => auth()->id()]);
            Ledger::post($accountId, 'credit', $amt, "Advance from {$c->name}", $p, $date);
            $c->increment('advance_balance', $amt);
        });
    }

    public static function useAdvance(Transaction $t, float $amt): void
    {
        DB::transaction(function () use ($t, $amt) {
            $t->refresh(); $c = $t->customer;
            if (!$c) return;
            $amt = round(min($amt, (float) $c->advance_balance, (float) $t->due), 2);
            if ($amt <= 0) return;
            Payment::create(['transaction_id' => $t->id, 'customer_id' => $c->id, 'type' => 'advance_use', 'method' => 'advance',
                'amount' => $amt, 'date' => now()->toDateString(), 'note' => 'Adjusted from advance balance', 'user_id' => auth()->id()]);
            $c->decrement('advance_balance', $amt);
            $t->recalc();
        });
    }

    /** Collect a lump sum against old dues, oldest first. Anything extra becomes advance. */
    public static function collectDues(Customer $c, float $amt, int $accountId, ?string $ref, $date): void
    {
        DB::transaction(function () use ($c, $amt, $accountId, $ref, $date) {
            $left = round($amt, 2);
            foreach ($c->transactions()->valid()->where('due', '>', 0)->orderBy('date')->orderBy('id')->get() as $t) {
                if ($left <= 0) break;
                $part = min($left, (float) $t->due);
                self::receive($t, $part, $accountId, $ref, $date, 'Due collection');
                $left = round($left - $part, 2);
            }
            if ($left > 0) self::deposit($c, $left, $accountId, $ref, $date, 'Advance (excess of due collection)');
        });
    }

    protected static function net(Transaction $t): array
    {
        $p = $t->payments()->get();
        return [
            round($p->where('type', 'payment')->sum('amount') - $p->where('type', 'refund')->sum('amount'), 2),
            round($p->where('type', 'advance_use')->sum('amount') - $p->where('type', 'advance_refund')->sum('amount'), 2),
        ];
    }

    protected static function payOut(Transaction $t, float $amt, string $to, string $reason): void
    {
        $c = $t->customer;
        if ($to === 'advance') {
            if (!$c) throw new \RuntimeException('Walk-in customers cannot receive advance credit. Refund to an account instead.');
            Payment::create(['transaction_id' => $t->id, 'customer_id' => $c->id, 'type' => 'advance_refund', 'method' => 'advance', 'amount' => $amt,
                'date' => now()->toDateString(), 'note' => $reason, 'user_id' => auth()->id()]);
            $c->increment('advance_balance', $amt);
        } elseif (str_starts_with($to, 'account:')) {
            $aid = (int) substr($to, 8);
            $p = Payment::create(['transaction_id' => $t->id, 'customer_id' => $t->customer_id, 'account_id' => $aid, 'type' => 'refund',
                'method' => Account::findOrFail($aid)->type, 'amount' => $amt, 'date' => now()->toDateString(), 'note' => $reason, 'user_id' => auth()->id()]);
            Ledger::post($aid, 'debit', $amt, "Refund {$t->receipt_no}", $p, now());
        } else {
            throw new \RuntimeException('Choose where the refund should go.');
        }
    }

    public static function cancel(Transaction $t, string $status, string $reason, string $refundTo): void
    {
        DB::transaction(function () use ($t, $status, $reason, $refundTo) {
            $t->refresh();
            if (!$t->isValid()) throw new \RuntimeException('This transaction is already cancelled / failed.');
            [$cash, $adv] = self::net($t);
            if ($adv > 0) {
                if (!$t->customer) throw new \RuntimeException('Cannot restore advance for a walk-in customer.');
                self::payOut($t, $adv, 'advance', "Cancel {$t->receipt_no}: advance restored");
            }
            if ($cash > 0) self::payOut($t, $cash, $refundTo, "Cancel {$t->receipt_no}: $reason");
            ProviderService::reverse($t);
            $t->status = $status; $t->cancelled_at = now()->toDateString(); $t->cancel_reason = $reason;
            $t->save(); $t->recalc();
            ActivityLog::note("Transaction {$t->receipt_no} marked $status. Refunded ₹" . ($cash + $adv), $t);
        });
    }

    /** Partial refund: reduces the bill (as extra discount) and returns money. */
    public static function refund(Transaction $t, float $amt, string $to, string $reason): void
    {
        DB::transaction(function () use ($t, $amt, $to, $reason) {
            $t->refresh(); $amt = round($amt, 2);
            if ($amt <= 0 || $amt > (float) $t->paid) throw new \RuntimeException('Refund must be between 0 and the amount already paid (₹' . $t->paid . ').');
            self::payOut($t, $amt, $to, "Refund {$t->receipt_no}: $reason");
            $t->discount = round((float) $t->discount + $amt, 2);
            TxService::totals($t, (float) $t->gst_amount > 0);
            $t->save(); $t->recalc();
            ActivityLog::note("Refund of ₹$amt on {$t->receipt_no}", $t);
        });
    }
}
