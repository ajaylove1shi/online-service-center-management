<?php
namespace App\Http\Controllers;

use App\Models\{Account, Customer, Expense, Payment, Product, Provider, Purchase, Service, ServiceCategory, Transaction, User};
use App\Services\{NotificationService, RecurringService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Cache, DB};

class DashboardController extends Controller
{
    public function index(Request $r)
    {
        Cache::remember('recurring-' . now()->toDateString(), 86400, fn() => RecurringService::run() + 1);
        $u = auth()->user();
        $today = now()->toDateString();
        $from = $r->input('from', now()->startOfMonth()->toDateString());
        $to = $r->input('to', $today);
        $fin = $u->hasPerm('finance') || $u->hasPerm('reports');

        $tx = fn() => Transaction::valid()->whereBetween('date', [$from, $to]);
        $exp = (float) Expense::whereBetween('date', [$from, $to])->sum('amount') + (float) Purchase::whereBetween('date', [$from, $to])->sum('total');
        $profitGross = (float) $tx()->sum('profit');
        $d = [
            'from' => $from, 'to' => $to, 'fin' => $fin,
            'customers' => Customer::count(), 'activeCustomers' => Customer::where('is_active', 1)->count(),
            'services' => Service::count(), 'categories' => ServiceCategory::count(),
            'cnt' => [
                'today' => Transaction::valid()->where('date', $today)->count(),
                'week' => Transaction::valid()->whereBetween('date', [now()->startOfWeek()->toDateString(), $today])->count(),
                'month' => Transaction::valid()->whereBetween('date', [now()->startOfMonth()->toDateString(), $today])->count(),
                'year' => Transaction::valid()->whereBetween('date', [now()->startOfYear()->toDateString(), $today])->count(),
            ],
            'sales' => (float) $tx()->sum('total'), 'income' => (float) $tx()->sum('income'),
            'expenses' => $exp, 'profit' => round($profitGross - $exp, 2),
            'outstanding' => (float) Transaction::valid()->sum('due'), 'advances' => (float) Customer::sum('advance_balance'),
            'status' => Transaction::whereBetween('date', [$from, $to])->select('status', DB::raw('count(*) c'))->groupBy('status')->pluck('c', 'status')->all(),
            'recentTx' => Transaction::with(['customer', 'service'])->latest('id')->limit(6)->get(),
            'notifications' => NotificationService::all(),
        ];
        if ($fin) {
            $acc = Account::where('is_active', 1)->get();
            $d['accByType'] = $acc->groupBy('type')->map(fn($g) => $g->sum('current_balance'))->all();
            $d['accounts'] = $acc;
            $d['providers'] = Provider::where('is_active', 1)->orderBy('wallet_balance')->get();
            $d['recentPay'] = Payment::with(['customer', 'account'])->whereIn('type', ['payment', 'advance_deposit'])->latest('id')->limit(6)->get();
            $d['recentExp'] = Expense::with('category')->latest('id')->limit(6)->get();

            $days = collect(range(29, 0))->map(fn($i) => now()->subDays($i)->toDateString());
            $inc = Transaction::valid()->where('date', '>=', $days->first())->select('date', DB::raw('sum(income) i'), DB::raw('sum(profit) p'))->groupBy('date')->get()->keyBy('date');
            $ex = Expense::where('date', '>=', $days->first())->select('date', DB::raw('sum(amount) a'))->groupBy('date')->pluck('a', 'date');
            $d['chartDaily'] = ['labels' => $days->map(fn($x) => date('d M', strtotime($x)))->all(),
                'revenue' => $days->map(fn($x) => (float) ($inc[$x]->i ?? 0))->all(), 'expense' => $days->map(fn($x) => (float) ($ex[$x] ?? 0))->all()];

            $months = collect(range(11, 0))->map(fn($i) => now()->startOfMonth()->subMonths($i));
            $mp = []; $me = []; $ml = [];
            foreach ($months as $m) {
                $a = $m->toDateString(); $b = $m->copy()->endOfMonth()->toDateString();
                $ml[] = $m->format('M y');
                $p = (float) Transaction::valid()->whereBetween('date', [$a, $b])->sum('profit');
                $e = (float) Expense::whereBetween('date', [$a, $b])->sum('amount') + (float) Purchase::whereBetween('date', [$a, $b])->sum('total');
                $me[] = $e; $mp[] = round($p - $e, 2);
            }
            $d['chartMonthly'] = ['labels' => $ml, 'expense' => $me, 'profit' => $mp];

            $d['byService'] = $tx()->join('services', 'services.id', '=', 'transactions.service_id')
                ->select('services.name', DB::raw('count(*) n'), DB::raw('sum(transactions.total) sales'), DB::raw('sum(transactions.profit) profit'))
                ->groupBy('services.name')->orderByDesc('profit')->limit(8)->get();
            $d['byOperator'] = $tx()->join('users', 'users.id', '=', 'transactions.user_id')
                ->select('users.name', DB::raw('count(*) n'), DB::raw('sum(transactions.total) sales'), DB::raw('sum(transactions.profit) profit'))
                ->groupBy('users.name')->orderByDesc('sales')->get();
        }
        return view('dashboard', $d);
    }

    public function search(Request $r)
    {
        $q = trim((string) $r->q);
        $u = auth()->user();
        $cust = $q && $u->hasPerm('customers') ? Customer::where(fn($w) => $w->where('name', 'like', "%$q%")->orWhere('mobile', 'like', "%$q%")->orWhere('code', 'like', "%$q%"))->limit(15)->get() : collect();
        $svc = $q ? Service::where(fn($w) => $w->where('name', 'like', "%$q%")->orWhere('code', 'like', "%$q%"))->limit(15)->get() : collect();
        $tx = $q && $u->hasPerm('transactions') ? Transaction::with('customer', 'service')->where(fn($w) => $w->where('receipt_no', 'like', "%$q%")->orWhere('reference_no', 'like', "%$q%")->orWhere('walk_in_name', 'like', "%$q%")->orWhere('walk_in_mobile', 'like', "%$q%"))->limit(20)->get() : collect();
        return view('misc.search', compact('q', 'cust', 'svc', 'tx'));
    }

    public function notifications() { return view('misc.notifications', ['items' => NotificationService::all()]); }

    public function customerApi(Request $r)
    {
        $q = trim((string) $r->q);
        return Customer::where('is_active', 1)->when($q, fn($x) => $x->where(fn($w) => $w->where('name', 'like', "%$q%")->orWhere('mobile', 'like', "%$q%")->orWhere('code', 'like', "%$q%")))
            ->orderBy('name')->limit(10)->get(['id', 'code', 'name', 'mobile', 'advance_balance']);
    }
}
