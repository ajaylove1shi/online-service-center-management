<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\{Ledger,Numbering};
class Transfer extends Model
{
    use Loggable;
    protected $guarded = [];
    
    public function from() { return $this->belongsTo(Account::class, 'from_account_id')->withTrashed(); }
    public function to() { return $this->belongsTo(Account::class, 'to_account_id')->withTrashed(); }
}
