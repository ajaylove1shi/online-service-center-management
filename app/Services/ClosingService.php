<?php
namespace App\Services;

use App\Models\{Account, AccountEntry, Expense, Payment, Purchase, Transaction, Transfer};

class ClosingService
{
    protected static function sum($q, string $dir): float
    {
        return (float) (clone $q)->where('direction', $dir)->sum('amount');
    }

    public static function compute(string $date): array
    {
        $cashIds = Account::where('type', 'cash')->pluck('id');
        $before = AccountEntry::whereIn('account_id', $cashIds)->where('date', '<', $date);
        $opening = round(self::sum($before, 'credit') - self::sum($before, 'debit'), 2);

        $day = AccountEntry::where('date', $date);
        $cashDay = (clone $day)->whereIn('account_id', $cashIds);
        $byType = fn(string $type, string $src, string $dir) => self::sum(
            (clone $day)->whereIn('account_id', Account::where('type', $type)->pluck('id'))->where('source_type', $src), $dir);

        $expenses = self::sum((clone $day)->where('source_type', Expense::class), 'debit');
        $line = [
            'cash_received' => self::sum((clone $cashDay)->where('source_type', Payment::class), 'credit'),
            'upi_received' => $byType('upi', Payment::class, 'credit'),
            'bank_received' => $byType('bank', Payment::class, 'credit'),
            'wallet_received' => $byType('wallet', Payment::class, 'credit') + $byType('other', Payment::class, 'credit'),
            'cash_refunds' => self::sum((clone $cashDay)->where('source_type', Payment::class), 'debit'),
            'cash_expenses' => self::sum((clone $cashDay)->where('source_type', Expense::class), 'debit'),
            'all_expenses' => $expenses,
            'cash_deposited' => self::sum((clone $cashDay)->where('source_type', Transfer::class), 'debit'),
            'cash_withdrawn' => self::sum((clone $cashDay)->where('source_type', Transfer::class), 'credit'),
        ];
        $cashIn = self::sum($cashDay, 'credit');
        $cashOut = self::sum($cashDay, 'debit');
        $line['cash_other_in'] = round($cashIn - $line['cash_received'] - $line['cash_withdrawn'], 2);
        $line['cash_other_out'] = round($cashOut - $line['cash_refunds'] - $line['cash_expenses'] - $line['cash_deposited'], 2);
        $income = (float) Transaction::valid()->where('date', $date)->sum('income');
        $profit = (float) Transaction::valid()->where('date', $date)->sum('profit');
        $purch = (float) Purchase::where('date', $date)->sum('total');

        return $line + [
            'opening' => $opening, 'cash_in' => round($cashIn, 2), 'cash_out' => round($cashOut, 2),
            'expected' => round($opening + $cashIn - $cashOut, 2),
            'revenue' => round($income, 2), 'billed' => (float) Transaction::valid()->where('date', $date)->sum('total'),
            'tx_count' => Transaction::valid()->where('date', $date)->count(),
            'op_expenses' => round($expenses + $purch, 2),
            'profit' => round($profit - $expenses - $purch, 2),
        ];
    }
}
