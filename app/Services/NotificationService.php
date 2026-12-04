<?php
namespace App\Services;

use App\Models\{Customer, DailyClosing, Product, Provider, Transaction};

class NotificationService
{
    public static function all(): array
    {
        $n = [];
        $today = now()->toDateString();
        $due = Transaction::valid()->where('due', '>', 0);
        if (($c = (clone $due)->count()) > 0) $n[] = ['warn', "$c transaction(s) have pending payments totalling ₹" . number_format((clone $due)->sum('due'), 2), route('reports.show', ['type' => 'outstanding'])];
        if (($c = (clone $due)->whereNotNull('due_date')->where('due_date', '<', $today)->count()) > 0) $n[] = ['danger', "$c payment(s) are overdue", route('reports.show', ['type' => 'outstanding'])];
        if (($c = (clone $due)->whereBetween('due_date', [$today, now()->addDays(3)->toDateString()])->count()) > 0) $n[] = ['info', "$c payment(s) fall due in the next 3 days", route('reports.show', ['type' => 'outstanding'])];
        foreach (Provider::where('is_active', true)->get() as $p) if ($p->isLow()) $n[] = ['danger', "Low wallet balance: {$p->name} (₹{$p->wallet_balance})", route('providers.show', $p)];
        foreach (Product::where('is_active', true)->get() as $p) if ($p->isLow()) $n[] = ['warn', "Low stock: {$p->name} ({$p->stock} {$p->unit} left)", route('res.index', 'products')];
        if (($c = Transaction::whereIn('status', ['pending', 'processing'])->count()) > 0) $n[] = ['info', "$c service application(s) pending / in progress", route('transactions.index', ['status' => 'pending'])];
        if (($c = Transaction::where('status', 'failed')->where('date', '>=', now()->subDays(7)->toDateString())->count()) > 0) $n[] = ['danger', "$c failed transaction(s) in the last 7 days", route('transactions.index', ['status' => 'failed'])];
        if (now()->hour >= 18 && !DailyClosing::where('date', $today)->exists()) $n[] = ['warn', "Today's closing is not done yet", route('closing.index')];
        $yesterday = now()->subDay()->toDateString();
        if (Transaction::where('date', $yesterday)->exists() && !DailyClosing::where('date', $yesterday)->exists()) $n[] = ['warn', 'Yesterday was not closed', route('closing.index', ['date' => $yesterday])];
        return $n;
    }
}
