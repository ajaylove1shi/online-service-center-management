<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;

class Numbering
{
    /** Atomic running number: prefix + zero-padded sequence stored in settings. */
    public static function next(string $key, string $prefix = '', int $pad = 5): string
    {
        return DB::transaction(function () use ($key, $prefix, $pad) {
            $row = DB::table('settings')->where('key', "seq_$key")->lockForUpdate()->first();
            $n = ($row ? (int) $row->value : 0) + 1;
            DB::table('settings')->updateOrInsert(['key' => "seq_$key"], ['value' => $n]);
            return $prefix . str_pad((string) $n, $pad, '0', STR_PAD_LEFT);
        });
    }
}
