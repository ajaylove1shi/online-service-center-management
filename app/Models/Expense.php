<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\{Ledger,Numbering};
class Expense extends Model
{
    use SoftDeletes, Loggable;
    protected $guarded = [];
    
    public function category() { return $this->belongsTo(ExpenseCategory::class, 'expense_category_id')->withTrashed(); }
    public function account() { return $this->belongsTo(Account::class)->withTrashed(); }
    public function employee() { return $this->belongsTo(User::class, 'employee_id'); }
    protected static function booted(): void
    {
        static::creating(function ($e) { $e->user_id ??= auth()->id(); });
        static::created(fn($e) => Ledger::post($e->account_id, 'debit', (float) $e->amount, 'Expense: ' . ($e->category->name ?? ''), $e, $e->date));
        static::updated(function ($e) {
            if ($e->wasChanged(['amount', 'account_id', 'date'])) {
                Ledger::reverse($e, 'Expense edited');
                Ledger::post($e->account_id, 'debit', (float) $e->amount, 'Expense: ' . ($e->category->name ?? ''), $e, $e->date);
            }
        });
        static::deleted(fn($e) => Ledger::reverse($e, 'Expense deleted'));
        static::restored(fn($e) => Ledger::post($e->account_id, 'debit', (float) $e->amount, 'Expense restored', $e, $e->date));
    }
}
