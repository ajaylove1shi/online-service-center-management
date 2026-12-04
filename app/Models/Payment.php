<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\{Ledger,Numbering};
class Payment extends Model
{
    
    protected $guarded = [];
    
    public function transaction() { return $this->belongsTo(Transaction::class); }
    public function customer() { return $this->belongsTo(Customer::class)->withTrashed(); }
    public function account() { return $this->belongsTo(Account::class)->withTrashed(); }
    public function user() { return $this->belongsTo(User::class); }
}
