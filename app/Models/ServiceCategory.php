<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\{Ledger,Numbering};
class ServiceCategory extends Model
{
    use SoftDeletes, Loggable;
    protected $guarded = [];
    
    public function services() { return $this->hasMany(Service::class); }
}
