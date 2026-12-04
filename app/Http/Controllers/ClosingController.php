<?php
namespace App\Http\Controllers;

use App\Models\{Account, ActivityLog, DailyClosing};
use App\Services\{ClosingService, Ledger};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClosingController extends Controller
{
    public function index(Request $r)
    {
        $date = $r->input('date', now()->toDateString());
        return view('closing.index', ['date' => $date, 'c' => ClosingService::compute($date), 'closed' => DailyClosing::where('date', $date)->first(),
            'history' => DailyClosing::with('closer')->latest('date')->limit(31)->get(), 'cashAccounts' => Account::where('type', 'cash')->get()]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['date' => 'required|date', 'actual_cash' => 'required|numeric|min:0', 'notes' => 'nullable|string', 'adjust' => 'nullable|boolean', 'cash_account_id' => 'nullable|exists:accounts,id']);
        if (DailyClosing::where('date', $d['date'])->exists()) return back()->with('err', 'This day is already closed.');
        return $this->attempt(function () use ($d, $r) {
            DB::transaction(function () use ($d, $r) {
                $c = ClosingService::compute($d['date']);
                $diff = round($d['actual_cash'] - $c['expected'], 2);
                if ($r->boolean('adjust') && $diff != 0) {
                    abort_unless(!empty($d['cash_account_id']), 422, 'Choose the cash account to adjust.');
                    Ledger::post((int) $d['cash_account_id'], $diff > 0 ? 'credit' : 'debit', abs($diff), 'Closing difference adjustment ' . $d['date'], null, $d['date']);
                }
                DailyClosing::create(['date' => $d['date'], 'opening_cash' => $c['opening'], 'cash_in' => $c['cash_in'], 'cash_out' => $c['cash_out'],
                    'expected_cash' => $c['expected'], 'actual_cash' => $d['actual_cash'], 'difference' => $diff, 'revenue' => $c['revenue'],
                    'expenses' => $c['op_expenses'], 'profit' => $c['profit'], 'notes' => $d['notes'] ?? null, 'closed_by' => auth()->id()]);
                ActivityLog::note("Day {$d['date']} closed. Difference ₹$diff");
            });
        }, 'Day closed successfully.');
    }

    public function show(DailyClosing $closing)
    {
        return view('closing.show', ['cl' => $closing, 'c' => ClosingService::compute($closing->date)]);
    }

    public function reopen(DailyClosing $closing)
    {
        abort_unless(auth()->user()->role === 'admin', 403, 'Only an admin can reopen a closed day.');
        ActivityLog::note("Day {$closing->date} reopened");
        $closing->delete();
        return back()->with('ok', 'Day reopened.');
    }
}
