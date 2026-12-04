<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\{Ledger,Numbering};
class Provider extends Model
{
    use SoftDeletes, Loggable;
    protected $guarded = [];
    
    public function entries() { return $this->hasMany(ProviderEntry::class); }
    public function isLow(): bool { return (float) $this->wallet_balance <= (float) $this->low_balance_alert; }
    protected static function booted(): void
    {
        static::created(function ($p) {
            $ob = (float) $p->opening_balance;
            $p->wallet_balance = 0; $p->saveQuietly();
            if ($ob != 0) \App\Services\ProviderService::post($p, $ob > 0 ? 'credit' : 'debit', 'opening', abs($ob), null, 'Opening balance');
        });
    }
}
