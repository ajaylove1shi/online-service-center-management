<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\{Ledger,Numbering};
class ExpenseCategory extends Model
{
    use SoftDeletes, Loggable;
    protected $guarded = [];
    
    public function expenses() { return $this->hasMany(Expense::class); }
}
