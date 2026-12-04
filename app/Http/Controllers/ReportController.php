<?php
namespace App\Http\Controllers;

use App\Models\{Account, AccountEntry, Attendance, Customer, Expense, Payment, Product, Provider, ProviderEntry, Purchase, Service, ServiceCategory, Transaction, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /** key => [title, filters shown] */
    const R = [
        'daily' => ['Daily Business Summary', ['range']],
        'sales' => ['Sales & Revenue Report', ['range', 'service', 'category', 'customer', 'user', 'status']],
        'service_profit' => ['Service-wise Profit', ['range', 'service', 'category', 'user']],
        'customers' => ['Customer-wise Report', ['range', 'customer']],
        'outstanding' => ['Customer Outstanding / Receivables', ['customer']],
        'collections' => ['Payment Collection Report', ['range', 'account', 'user']],
        'income_expense' => ['Income & Expense Report', ['range']],
        'pnl' => ['Profit & Loss Statement', ['range']],
        'ledger' => ['Account Ledger / Cashbook / Bankbook', ['range', 'account']],
        'provider' => ['Provider Wallet Report', ['range', 'provider']],
        'employees' => ['Employee Performance', ['range', 'user']],
        'inventory' => ['Inventory & Stock Valuation', []],
        'purchases' => ['Purchase Report', ['range']],
        'refunds' => ['Refund Report', ['range']],
        'cancelled' => ['Cancellation & Failed Report', ['range']],
        'gst' => ['GST Collected Report', ['range']],
    ];

    public function index() { return view('reports.index', ['reports' => self::R]); }

    public function show(Request $r, string $type)
    {
        abort_unless(isset(self::R[$type]), 404);
        $from = $r->input('from', now()->startOfMonth()->toDateString());
        $to = $r->input('to', now()->toDateString());
        $d = $this->{'r_' . $type}($r, $from, $to);
        if ($r->input('export') === 'csv') return $this->csv($type, $d);
        return view('reports.show', ['type' => $type, 'title' => self::R[$type][0], 'filters' => self::R[$type][1], 'from' => $from, 'to' => $to, 'd' => $d,
            'services' => Service::orderBy('name')->pluck('name', 'id'), 'categories' => ServiceCategory::orderBy('name')->pluck('name', 'id'),
            'customers' => Customer::orderBy('name')->limit(1500)->pluck('name', 'id'), 'users' => User::orderBy('name')->pluck('name', 'id'),
            'accounts' => Account::orderBy('name')->pluck('name', 'id'), 'providers' => Provider::orderBy('name')->pluck('name', 'id')]);
    }

    protected function csv(string $type, array $d)
    {
        return response()->streamDownload(function () use ($d) {
            $o = fopen('php://output', 'w');
            fwrite($o, "\xEF\xBB\xBF");
            fputcsv($o, array_map(fn($c) => $c[0], $d['cols']));
            foreach ($d['rows'] as $row) fputcsv($o, $row);
            fclose($o);
        }, "$type-" . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv']);
    }

    protected function tx(Request $r, string $from, string $to, bool $valid = true)
    {
        $q = Transaction::query()->whereBetween('date', [$from, $to]);
        if ($valid) $q->valid();
        foreach (['service_id', 'customer_id', 'user_id'] as $f) if ($r->filled($f)) $q->where($f, $r->$f);
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('category_id')) $q->whereHas('service', fn($s) => $s->where('service_category_id', $r->category_id));
        return $q;
    }

    protected function r_daily(Request $r, $from, $to): array
    {
        $t = Transaction::valid()->whereBetween('date', [$from, $to])->selectRaw('date, count(*) n, sum(total) total, sum(income) income, sum(service_cost) cost, sum(profit) profit')->groupBy('date')->get()->keyBy('date');
        $e = Expense::whereBetween('date', [$from, $to])->selectRaw('date, sum(amount) a')->groupBy('date')->pluck('a', 'date');
        $p = Purchase::whereBetween('date', [$from, $to])->selectRaw('date, sum(total) a')->groupBy('date')->pluck('a', 'date');
        $c = Payment::where('type', 'payment')->whereBetween('date', [$from, $to])->selectRaw('date, sum(amount) a')->groupBy('date')->pluck('a', 'date');
        $dates = collect(array_merge($t->keys()->all(), $e->keys()->all(), $p->keys()->all(), $c->keys()->all()))->unique()->sort();
        $rows = $dates->map(function ($d) use ($t, $e, $p, $c) {
            $x = $t[$d] ?? null; $ex = (float) ($e[$d] ?? 0) + (float) ($p[$d] ?? 0);
            return [$d, (int) ($x->n ?? 0), (float) ($x->total ?? 0), (float) ($x->income ?? 0), (float) ($x->cost ?? 0), (float) ($x->profit ?? 0), $ex, round((float) ($x->profit ?? 0) - $ex, 2), (float) ($c[$d] ?? 0)];
        })->values()->all();
        return ['cols' => [['Date', 'date'], ['Bills', 'num'], ['Billed total', 'money'], ['Income', 'money'], ['Service cost', 'money'], ['Service profit', 'money'], ['Expenses + purchases', 'money'], ['Net profit', 'money'], ['Payments received', 'money']], 'rows' => $rows,
            'note' => 'Income = service charge + extra charges - discounts + commission (portal fees & GST are pass-through). Net profit = service profit - expenses - purchases.'];
    }

    protected function r_sales(Request $r, $from, $to): array
    {
        $rows = $this->tx($r, $from, $to)->with(['customer', 'service', 'user'])->orderBy('date')->orderBy('id')->get()->map(fn($t) => [$t->date, $t->receipt_no, $t->party, $t->service->name ?? '', $t->status, (float) $t->service_charge + (float) $t->additional_charge - (float) $t->discount, (float) $t->portal_fee, (float) $t->gst_amount, (float) $t->total, (float) $t->paid, (float) $t->due, (float) $t->profit, $t->user->name ?? ''])->all();
        return ['cols' => [['Date', 'date'], ['Receipt', 'text'], ['Customer', 'text'], ['Service', 'text'], ['Status', 'text'], ['Net charge', 'money'], ['Portal fee', 'money'], ['GST', 'money'], ['Total', 'money'], ['Paid', 'money'], ['Due', 'money'], ['Profit', 'money'], ['Operator', 'text']], 'rows' => $rows];
    }

    protected function r_service_profit(Request $r, $from, $to): array
    {
        $q = $this->tx($r, $from, $to)->join('services', 'services.id', '=', 'transactions.service_id')->join('service_categories', 'service_categories.id', '=', 'services.service_category_id')
            ->selectRaw('services.name sname, service_categories.name cname, sum(transactions.quantity) qty, count(*) n, sum(transactions.total) total, sum(transactions.income) income, sum(transactions.service_cost) cost, sum(transactions.profit) profit')
            ->groupBy('services.name', 'service_categories.name')->orderByDesc('profit')->get();
        return ['cols' => [['Service', 'text'], ['Category', 'text'], ['Qty', 'num'], ['Bills', 'num'], ['Billed', 'money'], ['Income', 'money'], ['Cost', 'money'], ['Profit', 'money']],
            'rows' => $q->map(fn($x) => [$x->sname, $x->cname, (int) $x->qty, (int) $x->n, (float) $x->total, (float) $x->income, (float) $x->cost, (float) $x->profit])->all()];
    }

    protected function r_customers(Request $r, $from, $to): array
    {
        $q = $this->tx($r, $from, $to)->leftJoin('customers', 'customers.id', '=', 'transactions.customer_id')
            ->selectRaw("coalesce(customers.code,'-') code, coalesce(customers.name,'Walk-in customers') name, count(*) n, sum(transactions.total) total, sum(transactions.paid) paid, sum(transactions.due) due, sum(transactions.profit) profit")
            ->groupBy('customers.code', 'customers.name')->orderByDesc('total')->get();
        return ['cols' => [['Code', 'text'], ['Customer', 'text'], ['Bills', 'num'], ['Billed', 'money'], ['Paid', 'money'], ['Due', 'money'], ['Profit earned', 'money']],
            'rows' => $q->map(fn($x) => [$x->code, $x->name, (int) $x->n, (float) $x->total, (float) $x->paid, (float) $x->due, (float) $x->profit])->all()];
    }

    protected function r_outstanding(Request $r, $from, $to): array
    {
        $today = now()->toDateString();
        $q = Transaction::valid()->where('transactions.due', '>', 0)->join('customers', 'customers.id', '=', 'transactions.customer_id');
        if ($r->filled('customer_id')) $q->where('customers.id', $r->customer_id);
        $rows = $q->selectRaw("customers.name, customers.mobile, customers.advance_balance adv, count(*) n, sum(transactions.due) due, min(transactions.date) oldest, sum(case when transactions.due_date is not null and transactions.due_date < '$today' then transactions.due else 0 end) overdue")
            ->groupBy('customers.id', 'customers.name', 'customers.mobile', 'customers.advance_balance')->orderByDesc('due')->get();
        $walk = Transaction::valid()->whereNull('customer_id')->where('due', '>', 0)->sum('due');
        $out = $rows->map(fn($x) => [$x->name, $x->mobile, (int) $x->n, (float) $x->due, (float) $x->overdue, $x->oldest, (float) $x->adv])->all();
        if ($walk > 0 && !$r->filled('customer_id')) $out[] = ['Walk-in customers', '-', Transaction::valid()->whereNull('customer_id')->where('due', '>', 0)->count(), (float) $walk, 0.0, '', 0.0];
        return ['cols' => [['Customer', 'text'], ['Mobile', 'text'], ['Open bills', 'num'], ['Outstanding', 'money'], ['Overdue', 'money'], ['Oldest bill', 'date'], ['Advance held', 'money']], 'rows' => $out];
    }

    protected function r_collections(Request $r, $from, $to): array
    {
        $q = Payment::with(['transaction', 'customer', 'account', 'user'])->whereBetween('date', [$from, $to])->whereIn('type', ['payment', 'advance_deposit', 'refund']);
        if ($r->filled('account_id')) $q->where('account_id', $r->account_id);
        if ($r->filled('user_id')) $q->where('user_id', $r->user_id);
        $rows = $q->orderBy('date')->orderBy('id')->get()->map(fn($p) => [$p->date, $p->transaction->receipt_no ?? '-', $p->customer->name ?? ($p->transaction->walk_in_name ?? 'Walk-in'), ['payment' => 'Payment', 'advance_deposit' => 'Advance', 'refund' => 'Refund'][$p->type], $p->account->name ?? '-', $p->type === 'refund' ? -(float) $p->amount : (float) $p->amount, $p->user->name ?? ''])->all();
        return ['cols' => [['Date', 'date'], ['Receipt', 'text'], ['Customer', 'text'], ['Type', 'text'], ['Account', 'text'], ['Amount (refund negative)', 'money'], ['Collected by', 'text']], 'rows' => $rows];
    }

    protected function r_income_expense(Request $r, $from, $to): array
    {
        $rows = [];
        $inc = Transaction::valid()->whereBetween('date', [$from, $to])->join('services', 'services.id', '=', 'transactions.service_id')->join('service_categories', 'service_categories.id', '=', 'services.service_category_id')
            ->selectRaw('service_categories.name n, sum(transactions.income) s')->groupBy('service_categories.name')->get();
        foreach ($inc as $i) $rows[] = ['Income', $i->n, (float) $i->s];
        $ex = Expense::whereBetween('date', [$from, $to])->join('expense_categories', 'expense_categories.id', '=', 'expenses.expense_category_id')->selectRaw('expense_categories.name n, sum(expenses.amount) s')->groupBy('expense_categories.name')->get();
        foreach ($ex as $i) $rows[] = ['Expense', $i->n, (float) $i->s];
        if (($pur = (float) Purchase::whereBetween('date', [$from, $to])->sum('total')) > 0) $rows[] = ['Expense', 'Inventory purchases', $pur];
        $ti = collect($rows)->where(0, 'Income')->sum(2); $te = collect($rows)->where(0, 'Expense')->sum(2);
        $rows[] = ['Summary', 'Total income', $ti]; $rows[] = ['Summary', 'Total expenses', $te]; $rows[] = ['Summary', 'Income minus expenses (before service cost)', $ti - $te];
        return ['cols' => [['Type', 'text'], ['Head', 'text'], ['Amount', 'nosum']], 'rows' => $rows, 'note' => 'Service cost is not deducted here; see the Profit & Loss statement for net profit.'];
    }

    protected function r_pnl(Request $r, $from, $to): array
    {
        $t = Transaction::valid()->whereBetween('date', [$from, $to]);
        $charges = (float) (clone $t)->sum('service_charge') + (float) (clone $t)->sum('additional_charge');
        $disc = (float) (clone $t)->sum('discount'); $comm = (float) (clone $t)->sum('commission'); $cost = (float) (clone $t)->sum('service_cost');
        $gross = $charges - $disc + $comm; $gp = $gross - $cost;
        $rows = [['Service charges & additional charges', $charges], ['Less: discounts', -$disc], ['Commission income', $comm], ['TOTAL INCOME', $gross], ['Less: direct service cost', -$cost], ['GROSS PROFIT', $gp]];
        $opex = 0;
        foreach (Expense::whereBetween('date', [$from, $to])->join('expense_categories', 'expense_categories.id', '=', 'expenses.expense_category_id')->selectRaw('expense_categories.name n, sum(expenses.amount) s')->groupBy('expense_categories.name')->get() as $e) { $rows[] = ['Expense: ' . $e->n, -(float) $e->s]; $opex += $e->s; }
        if (($pur = (float) Purchase::whereBetween('date', [$from, $to])->sum('total')) > 0) { $rows[] = ['Inventory purchases', -$pur]; $opex += $pur; }
        $rows[] = ['TOTAL OPERATING COSTS', -$opex]; $rows[] = ['NET PROFIT / (LOSS)', $gp - $opex];
        $rows[] = ['Memo: portal fees collected (pass-through, excluded)', (float) (clone $t)->sum('portal_fee')];
        $rows[] = ['Memo: GST collected (liability, excluded)', (float) (clone $t)->sum('gst_amount')];
        return ['cols' => [['Particulars', 'text'], ['Amount (₹)', 'nosum']], 'rows' => $rows, 'bold' => ['TOTAL INCOME', 'GROSS PROFIT', 'TOTAL OPERATING COSTS', 'NET PROFIT / (LOSS)'],
            'note' => 'Account transfers, provider wallet recharges, advance deposits and customer payments are balance-sheet movements and never appear here, so nothing is counted twice.'];
    }

    protected function r_ledger(Request $r, $from, $to): array
    {
        if (!$r->filled('account_id')) return ['cols' => [['Date', 'date'], ['Description', 'text'], ['Credit (in)', 'money'], ['Debit (out)', 'money'], ['Balance', 'bal']], 'rows' => [], 'note' => 'Select an account above to view its cashbook / bankbook.'];
        $q = AccountEntry::where('account_id', $r->account_id);
        $open = (float) (clone $q)->where('date', '<', $from)->where('direction', 'credit')->sum('amount') - (float) (clone $q)->where('date', '<', $from)->where('direction', 'debit')->sum('amount');
        $bal = $open;
        $rows = [[$from, 'Opening balance', 0.0, 0.0, round($bal, 2)]];
        foreach ($q->whereBetween('date', [$from, $to])->orderBy('date')->orderBy('id')->get() as $e) {
            $bal += $e->direction === 'credit' ? $e->amount : -$e->amount;
            $rows[] = [$e->date, $e->description, $e->direction === 'credit' ? (float) $e->amount : 0.0, $e->direction === 'debit' ? (float) $e->amount : 0.0, round($bal, 2)];
        }
        return ['cols' => [['Date', 'date'], ['Description', 'text'], ['Credit (in)', 'money'], ['Debit (out)', 'money'], ['Balance', 'bal']], 'rows' => $rows];
    }

    protected function r_provider(Request $r, $from, $to): array
    {
        $q = ProviderEntry::with('provider')->whereBetween('date', [$from, $to]);
        if ($r->filled('provider_id')) $q->where('provider_id', $r->provider_id);
        return ['cols' => [['Date', 'date'], ['Provider', 'text'], ['Type', 'text'], ['Note', 'text'], ['Credit', 'money'], ['Debit', 'money'], ['Balance', 'bal']],
            'rows' => $q->orderBy('date')->orderBy('id')->get()->map(fn($e) => [$e->date, $e->provider->name ?? '', ucfirst($e->type), $e->note, $e->direction === 'credit' ? (float) $e->amount : 0.0, $e->direction === 'debit' ? (float) $e->amount : 0.0, (float) $e->balance_after])->all()];
    }

    protected function r_employees(Request $r, $from, $to): array
    {
        $rows = [];
        foreach (User::when($r->filled('user_id'), fn($q) => $q->where('id', $r->user_id))->orderBy('name')->get() as $u) {
            $t = Transaction::valid()->where('user_id', $u->id)->whereBetween('date', [$from, $to]);
            $rows[] = [$u->name, ucfirst($u->role), (int) (clone $t)->count(), (float) (clone $t)->sum('total'), (float) (clone $t)->sum('profit'),
                (float) Payment::where('user_id', $u->id)->where('type', 'payment')->whereBetween('date', [$from, $to])->sum('amount'),
                (int) Attendance::where('user_id', $u->id)->whereBetween('date', [$from, $to])->where('status', 'present')->count()];
        }
        return ['cols' => [['Employee', 'text'], ['Role', 'text'], ['Bills', 'num'], ['Billed', 'money'], ['Profit generated', 'money'], ['Collections', 'money'], ['Days present', 'num']], 'rows' => $rows];
    }

    protected function r_inventory(Request $r, $from, $to): array
    {
        $rows = Product::orderBy('name')->get()->map(fn($p) => [$p->name, $p->category, (float) $p->stock, $p->unit, (float) $p->purchase_price, round($p->stock * $p->purchase_price, 2), round($p->stock * $p->selling_price, 2), $p->isLow() ? 'LOW' : 'OK'])->all();
        return ['cols' => [['Product', 'text'], ['Category', 'text'], ['Stock', 'nosum'], ['Unit', 'text'], ['Buy price', 'nosum'], ['Stock value (cost)', 'money'], ['Stock value (selling)', 'money'], ['Status', 'text']], 'rows' => $rows];
    }

    protected function r_purchases(Request $r, $from, $to): array
    {
        return ['cols' => [['Date', 'date'], ['Bill no.', 'text'], ['Paid from', 'text'], ['Total', 'money'], ['Note', 'text']],
            'rows' => Purchase::with('account')->whereBetween('date', [$from, $to])->orderBy('date')->get()->map(fn($p) => [$p->date, $p->invoice_no, $p->account->name ?? '', (float) $p->total, $p->note])->all()];
    }

    protected function r_refunds(Request $r, $from, $to): array
    {
        return ['cols' => [['Date', 'date'], ['Receipt', 'text'], ['Customer', 'text'], ['Refunded to', 'text'], ['Amount', 'money'], ['Note', 'text']],
            'rows' => Payment::with(['transaction', 'account', 'customer'])->whereIn('type', ['refund', 'advance_refund'])->whereBetween('date', [$from, $to])->orderBy('date')->get()
                ->map(fn($p) => [$p->date, $p->transaction->receipt_no ?? '', $p->customer->name ?? ($p->transaction->walk_in_name ?? 'Walk-in'), $p->type === 'refund' ? ($p->account->name ?? 'Account') : 'Customer advance', (float) $p->amount, $p->note])->all()];
    }

    protected function r_cancelled(Request $r, $from, $to): array
    {
        return ['cols' => [['Date', 'date'], ['Receipt', 'text'], ['Customer', 'text'], ['Service', 'text'], ['Status', 'text'], ['Bill total', 'money'], ['Reason', 'text']],
            'rows' => Transaction::with(['customer', 'service'])->whereIn('status', ['cancelled', 'failed'])->whereBetween('date', [$from, $to])->orderBy('date')->get()
                ->map(fn($t) => [$t->date, $t->receipt_no, $t->party, $t->service->name ?? '', ucfirst($t->status), (float) $t->total, $t->cancel_reason])->all()];
    }

    protected function r_gst(Request $r, $from, $to): array
    {
        return ['cols' => [['Date', 'date'], ['Taxable value', 'money'], ['GST collected', 'money']],
            'rows' => Transaction::valid()->where('gst_amount', '>', 0)->whereBetween('date', [$from, $to])->selectRaw('date, sum(service_charge + additional_charge - discount) base, sum(gst_amount) gst')->groupBy('date')->orderBy('date')->get()->map(fn($x) => [$x->date, (float) $x->base, (float) $x->gst])->all()];
    }
}
