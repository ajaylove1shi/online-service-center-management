<?php
namespace App\Services;

use App\Models\Expense;
use Carbon\Carbon;

class RecurringService
{
    public static function run(): int
    {
        $n = 0;
        foreach (Expense::where('is_recurring', true)->whereNotNull('next_due')->where('next_due', '<=', now()->toDateString())->get() as $tpl) {
            $guard = 0;
            while ($tpl->next_due && $tpl->next_due <= now()->toDateString() && $guard++ < 24) {
                try {
                    $c = $tpl->replicate(['next_due']);
                    $c->date = $tpl->next_due; $c->is_recurring = false; $c->recur_every = null;
                    $c->save(); $n++;
                } catch (\Throwable $e) { /* closed day etc. - skip */ }
                $d = Carbon::parse($tpl->next_due);
                $tpl->next_due = match ($tpl->recur_every) { 'weekly' => $d->addWeek(), 'yearly' => $d->addYear(), default => $d->addMonth() };
                $tpl->next_due = Carbon::parse($tpl->next_due)->toDateString();
                $tpl->saveQuietly();
            }
        }
        return $n;
    }
}
