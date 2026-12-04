<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\{Ledger,Numbering};
class Attendance extends Model
{
    
    protected $guarded = [];
    
    public function user() { return $this->belongsTo(User::class); }
}
