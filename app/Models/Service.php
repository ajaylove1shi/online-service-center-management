<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\{Ledger,Numbering};
class Service extends Model
{
    use SoftDeletes, Loggable;
    protected $guarded = [];
    
    public function category() { return $this->belongsTo(ServiceCategory::class, 'service_category_id')->withTrashed(); }
    public function provider() { return $this->belongsTo(Provider::class)->withTrashed(); }
    public function transactions() { return $this->hasMany(Transaction::class); }
    public function fieldList(): array { return array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $this->custom_fields)))); }
}
