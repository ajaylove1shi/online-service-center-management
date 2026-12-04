<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\{Ledger,Numbering};
class AccountEntry extends Model
{
    
    protected $guarded = [];
    
    public function account() { return $this->belongsTo(Account::class)->withTrashed(); }
    public function user() { return $this->belongsTo(User::class); }
}
