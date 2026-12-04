<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\{Ledger,Numbering};
class ActivityLog extends Model
{
    
    protected $guarded = [];
    
    public function user() { return $this->belongsTo(User::class); }
    public static function note(string $text, $subject = null): void
    {
        static::create(['user_id' => auth()->id(), 'action' => 'note', 'subject_type' => $subject ? get_class($subject) : null,
            'subject_id' => $subject?->getKey(), 'description' => $text, 'ip' => request()->ip()]);
    }
}
