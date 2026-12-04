<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\{Ledger,Numbering};
class DailyClosing extends Model
{
    
    protected $guarded = [];
    
    public function closer() { return $this->belongsTo(User::class, 'closed_by'); }
}
