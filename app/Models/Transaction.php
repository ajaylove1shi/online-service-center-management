<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\{Ledger,Numbering};
class Transaction extends Model
{
    use SoftDeletes, Loggable;
    protected $guarded = [];
    
    public function customer() { return $this->belongsTo(Customer::class)->withTrashed(); }
    public function service() { return $this->belongsTo(Service::class)->withTrashed(); }
    public function provider() { return $this->belongsTo(Provider::class)->withTrashed(); }
    public function user() { return $this->belongsTo(User::class); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function attachments() { return $this->morphMany(Attachment::class, 'attachable'); }
    public function scopeValid($q) { return $q->whereNotIn('status', ['cancelled', 'failed']); }
    public function isValid(): bool { return !in_array($this->status, ['cancelled', 'failed']); }
    public function getPartyAttribute(): string { return $this->customer?->name ?? ($this->walk_in_name ?: 'Walk-in Customer'); }
    public function extra(): array { return json_decode($this->extra_data ?: '[]', true) ?: []; }

    /** Re-derive paid/due from the payment rows. */
    public function recalc(): void
    {
        $p = $this->payments()->get();
        $paid = $p->whereIn('type', ['payment', 'advance_use'])->sum('amount') - $p->whereIn('type', ['refund', 'advance_refund'])->sum('amount');
        $this->paid = round($paid, 2);
        $this->due = $this->isValid() ? max(round($this->total - $this->paid, 2), 0) : 0;
        $this->saveQuietly();
    }
}
