@extends('layouts.app')
@section('title','Dashboard')
@section('content')
@php $m = fn($v) => '₹'.number_format($v, 2); $u = auth()->user(); @endphp
<div class="flex flex-col lg:flex-row lg:items-end gap-4 mb-6">
  <div class="flex-1"><h1>Hello, {{ explode(' ', $u->name)[0] }} 👋</h1><p class="text-sm text-slate-500 mt-1">Here’s how the business is doing · {{ \Carbon\Carbon::parse($from)->format('d M') }} – {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</p></div>
  <form class="noprint flex flex-wrap items-end gap-2">
    <div><label class="lbl" for="from">From</label><input id="from" type="date" name="from" value="{{ $from }}" class="input"></div>
    <div><label class="lbl" for="to">To</label><input id="to" type="date" name="to" value="{{ $to }}" class="input"></div>
    <button class="btn">Apply</button><a href="{{ route('dashboard') }}" class="btn-sec">Reset</a>
  </form>
</div>

<div class="noprint grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
  @if($u->hasPerm('transactions'))<a href="{{ route('transactions.create') }}" class="btn !justify-start !py-3">@include('partials.icon',['n'=>'plus','c'=>'w-5 h-5']) New transaction</a>@endif
  @if($u->hasPerm('customers'))<a href="{{ route('res.create','customers') }}" class="btn-sec !justify-start !py-3">@include('partials.icon',['n'=>'users','c'=>'w-5 h-5']) Add customer</a>@endif
  @if($u->hasPerm('finance'))<a href="{{ route('res.create','expenses') }}" class="btn-sec !justify-start !py-3">@include('partials.icon',['n'=>'trend','c'=>'w-5 h-5']) Add expense</a>
  <a href="{{ route('accounts.transfer') }}" class="btn-sec !justify-start !py-3">@include('partials.icon',['n'=>'swap','c'=>'w-5 h-5']) Transfer / cash entry</a>@endif
  @if($u->hasPerm('closing'))<a href="{{ route('closing.index') }}" class="btn-sec !justify-start !py-3">@include('partials.icon',['n'=>'clock','c'=>'w-5 h-5']) Close day</a>@endif
</div>

@if(count($notifications))
<div class="mb-6 rounded-2xl bg-amber-50 ring-1 ring-amber-200 p-4">
  <div class="flex items-center gap-2 text-sm font-semibold text-amber-900 mb-2">@include('partials.icon',['n'=>'bell','c'=>'w-4 h-4']) Needs attention <span class="badge !bg-amber-200 !text-amber-900">{{ count($notifications) }}</span><a href="{{ route('notifications') }}" class="ml-auto text-xs font-medium text-amber-800 hover:underline">View all</a></div>
  <ul class="grid md:grid-cols-2 gap-x-6 gap-y-1 text-sm">@foreach(array_slice($notifications,0,6) as [$lvl,$txt,$url])<li><a href="{{ $url }}" class="flex gap-2 hover:underline {{ $lvl==='danger'?'text-rose-700':'text-amber-900' }}"><span>•</span><span>{{ $txt }}</span></a></li>@endforeach</ul>
</div>
@endif

<div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 mb-4">
  @include('partials.stat',['label'=>'Sales billed','value'=>$m($sales),'icon'=>'doc','tone'=>'indigo','sub'=>$cnt['month'].' bills this month'])
  @include('partials.stat',['label'=>'Income earned','value'=>$m($income),'icon'=>'trend','tone'=>'green'])
  @if($fin)
  @include('partials.stat',['label'=>'Expenses & purchases','value'=>$m($expenses),'icon'=>'cart','tone'=>'red'])
  @include('partials.stat',['label'=>'Net profit','value'=>$m($profit),'icon'=>'chart','tone'=>$profit>=0?'green':'red','vt'=>$profit>=0?'green':'red'])
  @endif
  @include('partials.stat',['label'=>'Customer outstanding','value'=>$m($outstanding),'icon'=>'clock','tone'=>'amber'])
  @include('partials.stat',['label'=>'Advances held','value'=>$m($advances),'icon'=>'wallet','tone'=>'sky'])
  @include('partials.stat',['label'=>'Customers','value'=>$activeCustomers.' active','icon'=>'users','tone'=>'slate','sub'=>$customers.' total'])
  @include('partials.stat',['label'=>'Services','value'=>$services,'icon'=>'grid','tone'=>'slate','sub'=>$categories.' categories'])
</div>

<div class="grid lg:grid-cols-3 gap-4 mb-4">
  <div class="card"><div class="card-title">Transactions</div>
    <div class="grid grid-cols-4 gap-2 text-center">@foreach(['today'=>'Today','week'=>'Week','month'=>'Month','year'=>'Year'] as $k=>$l)<div class="rounded-xl bg-slate-50 py-3"><div class="text-lg font-bold">{{ $cnt[$k] }}</div><div class="text-[11px] text-slate-500">{{ $l }}</div></div>@endforeach</div></div>
  <div class="card lg:col-span-2"><div class="card-title">Status in period</div>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">@foreach(['pending'=>'amber','processing'=>'sky','completed'=>'emerald','failed'=>'rose'] as $s=>$c)
      <a href="{{ route('transactions.index',['status'=>$s,'from'=>$from,'to'=>$to]) }}" class="rounded-xl bg-{{ $c }}-50 text-{{ $c }}-700 px-3 py-3 transition hover:shadow"><div class="text-xl font-bold">{{ $status[$s] ?? 0 }}</div><div class="text-xs capitalize">{{ $s }}</div></a>@endforeach</div></div>
</div>

@if($fin)
<div class="grid grid-cols-2 lg:grid-cols-5 gap-3 mb-4">
  @foreach(['cash'=>['Cash','wallet'],'bank'=>['Bank','doc'],'upi'=>['UPI','swap'],'wallet'=>['Wallets','wallet'],'other'=>['Other','grid']] as $k=>[$l,$ic])
    @include('partials.stat',['label'=>$l.' balance','value'=>$m($accByType[$k] ?? 0),'icon'=>$ic,'tone'=>'indigo'])@endforeach
</div>
<div class="grid lg:grid-cols-2 gap-4 mb-4">
  <div class="card"><div class="card-title">Income vs expenses · last 30 days</div><div class="h-64"><canvas id="c1" aria-label="Income vs expenses chart" role="img"></canvas></div></div>
  <div class="card"><div class="card-title">Net profit &amp; expenses · last 12 months</div><div class="h-64"><canvas id="c2" aria-label="Monthly profit chart" role="img"></canvas></div></div>
</div>
<div class="grid lg:grid-cols-3 gap-4 mb-4">
  <div class="card !p-0 overflow-hidden"><div class="card-title px-5 pt-4 !mb-2">Provider wallets</div><div class="overflow-x-auto"><table class="tbl">@forelse($providers as $p)<tr><td><a class="link" href="{{ route('providers.show',$p) }}">{{ $p->name }}</a></td><td class="text-right font-semibold {{ $p->isLow()?'text-rose-600':'' }}">@inr($p->wallet_balance){!! $p->isLow()?' ⚠':'' !!}</td></tr>@empty<tr><td class="text-slate-400">No providers yet</td></tr>@endforelse</table></div></div>
  <div class="card !p-0 overflow-hidden"><div class="card-title px-5 pt-4 !mb-2">Top services by profit</div><div class="overflow-x-auto"><table class="tbl"><tr><th>Service</th><th class="text-right">Bills</th><th class="text-right">Profit</th></tr>@forelse($byService as $x)<tr><td class="max-w-[12rem] truncate">{{ $x->name }}</td><td class="text-right">{{ $x->n }}</td><td class="text-right font-medium">@inr($x->profit)</td></tr>@empty<tr><td colspan="3" class="text-slate-400">No data</td></tr>@endforelse</table></div></div>
  <div class="card !p-0 overflow-hidden"><div class="card-title px-5 pt-4 !mb-2">Operator performance</div><div class="overflow-x-auto"><table class="tbl"><tr><th>Operator</th><th class="text-right">Bills</th><th class="text-right">Sales</th></tr>@forelse($byOperator as $x)<tr><td>{{ $x->name }}</td><td class="text-right">{{ $x->n }}</td><td class="text-right font-medium">@inr($x->sales)</td></tr>@empty<tr><td colspan="3" class="text-slate-400">No data</td></tr>@endforelse</table></div></div>
</div>
@endif

<div class="grid lg:grid-cols-3 gap-4">
  <div class="card !p-0 overflow-hidden"><div class="flex items-center px-5 pt-4 mb-2"><div class="card-title !mb-0">Recent transactions</div><a href="{{ route('transactions.index') }}" class="ml-auto text-xs link">View all</a></div><div class="overflow-x-auto"><table class="tbl">@forelse($recentTx as $t)<tr><td><a class="link" href="{{ route('transactions.show',$t) }}">{{ $t->receipt_no }}</a><div class="text-xs text-slate-400">{{ $t->party }}</div></td><td class="text-right font-semibold">@inr($t->total)</td></tr>@empty<tr><td class="text-slate-400">No transactions yet</td></tr>@endforelse</table></div></div>
  @if($fin)
  <div class="card !p-0 overflow-hidden"><div class="card-title px-5 pt-4 !mb-2">Recent payments</div><div class="overflow-x-auto"><table class="tbl">@forelse($recentPay as $p)<tr><td>{{ $p->customer->name ?? 'Walk-in' }}<div class="text-xs text-slate-400">@d($p->date) · {{ $p->account->name ?? '' }}</div></td><td class="text-right font-semibold text-emerald-600">@inr($p->amount)</td></tr>@empty<tr><td class="text-slate-400">No payments yet</td></tr>@endforelse</table></div></div>
  <div class="card !p-0 overflow-hidden"><div class="card-title px-5 pt-4 !mb-2">Recent expenses</div><div class="overflow-x-auto"><table class="tbl">@forelse($recentExp as $e)<tr><td>{{ $e->category->name ?? '' }}<div class="text-xs text-slate-400">@d($e->date)</div></td><td class="text-right font-semibold text-rose-600">@inr($e->amount)</td></tr>@empty<tr><td class="text-slate-400">No expenses yet</td></tr>@endforelse</table></div></div>
  @endif
</div>

@if($fin)
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const d1=@json($chartDaily), d2=@json($chartMonthly);
Chart.defaults.font.family='Inter, sans-serif'; Chart.defaults.color='#64748b';
const opt={responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom',labels:{usePointStyle:true,boxWidth:8}}},scales:{y:{grid:{color:'#f1f5f9'},beginAtZero:true},x:{grid:{display:false},ticks:{maxTicksLimit:8}}}};
new Chart(c1,{type:'line',data:{labels:d1.labels,datasets:[{label:'Income',data:d1.revenue,borderColor:'#10b981',backgroundColor:'rgba(16,185,129,.12)',fill:true,tension:.35,pointRadius:0},{label:'Expenses',data:d1.expense,borderColor:'#f43f5e',tension:.35,pointRadius:0}]},options:opt});
new Chart(c2,{type:'bar',data:{labels:d2.labels,datasets:[{label:'Net profit',data:d2.profit,backgroundColor:'#6366f1',borderRadius:6},{label:'Expenses',data:d2.expense,backgroundColor:'#fbbf24',borderRadius:6}]},options:opt});
</script>
@endpush
@endif
@endsection
