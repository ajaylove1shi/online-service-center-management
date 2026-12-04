<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\{Ledger,Numbering};
class Setting extends Model
{
    
    protected $guarded = [];
    
    protected $primaryKey = 'key'; public $incrementing = false; protected $keyType = 'string'; public $timestamps = false;
    protected static array $cache = [];
    public static function get(string $k, $default = null)
    {
        if (!array_key_exists($k, static::$cache)) static::$cache[$k] = static::find($k)?->value;
        return static::$cache[$k] ?? $default;
    }
    public static function put(string $k, $v): void
    {
        static::updateOrCreate(['key' => $k], ['value' => $v]); static::$cache[$k] = $v;
    }
}
