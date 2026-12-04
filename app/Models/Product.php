<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\{Ledger,Numbering};
class Product extends Model
{
    use SoftDeletes, Loggable;
    protected $guarded = [];
    
    public function movements() { return $this->hasMany(StockMovement::class); }
    public function isLow(): bool { return (float) $this->stock <= (float) $this->min_stock; }
}
