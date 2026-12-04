<?php
namespace App\Models;

trait Loggable
{
    public static function bootLoggable(): void
    {
        foreach (['created', 'updated', 'deleted'] as $ev) {
            static::$ev(function ($m) use ($ev) {
                $desc = class_basename($m) . ' #' . $m->getKey() . ' ' . $ev;
                if ($ev === 'updated') {
                    $ch = collect($m->getChanges())->except(['updated_at', 'current_balance', 'wallet_balance', 'stock', 'paid', 'due', 'advance_balance'])->all();
                    if (!$ch) return;
                    $desc .= ': ' . mb_substr(json_encode($ch), 0, 400);
                }
                ActivityLog::create(['user_id' => auth()->id(), 'action' => $ev, 'subject_type' => get_class($m),
                    'subject_id' => $m->getKey(), 'description' => $desc, 'ip' => request()->ip()]);
            });
        }
    }
}
