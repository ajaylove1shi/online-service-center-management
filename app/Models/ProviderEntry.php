<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\{Ledger,Numbering};
class ProviderEntry extends Model
{
    
    protected $guarded = [];
    
    public function provider() { return $this->belongsTo(Provider::class)->withTrashed(); }
    public function transaction() { return $this->belongsTo(Transaction::class); }
}
