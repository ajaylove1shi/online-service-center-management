<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\{Ledger,Numbering};
class Purchase extends Model
{
    use SoftDeletes, Loggable;
    protected $guarded = [];
    
    public function account() { return $this->belongsTo(Account::class)->withTrashed(); }
    public function items() { return $this->hasMany(PurchaseItem::class); }
}
