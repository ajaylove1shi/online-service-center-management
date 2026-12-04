<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\{Ledger,Numbering};
class Account extends Model
{
    use SoftDeletes, Loggable;
    protected $guarded = [];
    
    public function entries() { return $this->hasMany(AccountEntry::class); }
    protected static function booted(): void
    {
        static::created(function ($a) {
            $ob = (float) $a->opening_balance;
            if ($ob != 0) {
                $a->current_balance = 0; $a->saveQuietly();
                Ledger::post($a->id, $ob > 0 ? 'credit' : 'debit', abs($ob), 'Opening balance', $a, null, false);
            }
        });
    }
}
