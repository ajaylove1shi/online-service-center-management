<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\{Ledger,Numbering};
class Customer extends Model
{
    use SoftDeletes, Loggable;
    protected $guarded = [];
    
    protected static function booted(): void
    {
        static::creating(function ($c) { if (!$c->code) $c->code = Numbering::next('customer', 'CUST', 5); });
    }
    public function transactions() { return $this->hasMany(Transaction::class); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function attachments() { return $this->morphMany(Attachment::class, 'attachable'); }
    public function outstanding(): float { return (float) $this->transactions()->valid()->sum('due'); }
}
