<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\{Ledger,Numbering};
class StockMovement extends Model
{
    
    protected $guarded = [];
    
    public function product() { return $this->belongsTo(Product::class)->withTrashed(); }
}
