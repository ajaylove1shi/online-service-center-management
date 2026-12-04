<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#4f46e5">
<title>@yield('title', 'Dashboard') · {{ \App\Models\Setting::get('business_name', 'Service Center') }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config={theme:{extend:{fontFamily:{sans:['Inter','ui-sans-serif','system-ui','sans-serif']}}}}</script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
<style type="text/tailwindcss">
  h1{@apply text-xl sm:text-2xl font-bold tracking-tight text-slate-900}
  .btn{@apply inline-flex items-center justify-center gap-1.5 px-4 min-h-[40px] rounded-xl text-sm font-semibold bg-indigo-600 text-white shadow-sm transition hover:bg-indigo-700 active:scale-[.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-indigo-500 cursor-pointer disabled:opacity-50}
  .btn-sec{@apply inline-flex items-center justify-center gap-1.5 px-4 min-h-[40px] rounded-xl text-sm font-semibold bg-white text-slate-700 ring-1 ring-slate-300 shadow-sm transition hover:bg-slate-50 hover:ring-slate-400 active:scale-[.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 cursor-pointer}
  .btn-red{@apply inline-flex items-center justify-center gap-1.5 px-4 min-h-[40px] rounded-xl text-sm font-semibold bg-rose-600 text-white shadow-sm transition hover:bg-rose-700 active:scale-[.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-rose-500 cursor-pointer}
  .btn-sm{@apply px-3 min-h-[32px] text-xs rounded-lg}
  .input{@apply w-full min-h-[40px] rounded-xl border-0 ring-1 ring-slate-300 bg-white px-3 py-2 text-base sm:text-sm text-slate-900 placeholder:text-slate-400 transition focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:bg-slate-100}
  .lbl{@apply block text-xs font-semibold text-slate-600 mb-1.5}
  .card{@apply bg-white rounded-2xl ring-1 ring-slate-200/80 shadow-sm p-4 sm:p-5}
  .card-title{@apply text-sm font-semibold text-slate-900 mb-3}
  .tbl{@apply w-full text-sm}
  .tbl th{@apply text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 px-4 py-3 bg-slate-50 whitespace-nowrap}
  .tbl td{@apply px-4 py-3 border-t border-slate-100 whitespace-nowrap text-slate-700}
  .tbl tbody tr,.tbl tr+tr{@apply transition-colors}
  .tbl tr:hover td{@apply bg-slate-50/70}
  .badge{@apply inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700 capitalize}
  a.link{@apply text-indigo-600 font-medium hover:underline}
</style>
<style>
  [x-cloak]{display:none!important}
  @media (max-width:640px){
    .tbl-stack thead,.tbl-stack tr:first-child:has(th){display:none}
    .tbl-stack tr{display:block;padding:.5rem 0;border-top:8px solid #f1f5f9}
    .tbl-stack td{display:flex;justify-content:space-between;align-items:center;gap:1rem;border:0;padding:.3rem 1rem;white-space:normal;text-align:right}
    .tbl-stack td::before{content:attr(data-label);font-weight:600;font-size:.75rem;color:#64748b;text-align:left;flex-shrink:0}
    .tbl-stack td[data-label=""]::before{display:none}
  }
  @media print{.noprint{display:none!important}body{background:#fff!important}.main{margin:0!important}.card{box-shadow:none!important}}
</style>
</head>
<body class="h-full bg-slate-50 font-sans text-slate-800 antialiased" x-data="{side:false,user:false}" @keydown.escape.window="side=false;user=false" :class="side ? 'overflow-hidden lg:overflow-auto' : ''">
@php
  $u = auth()->user();
  $nav = [
    'Overview' => [['Dashboard','home','dashboard',null,[],['dashboard']]],
    'Sales' => [
      ['New Transaction','plus','transactions.create','transactions',[],['transactions.create']],
      ['Transactions','doc','transactions.index','transactions',[],['transactions.index','transactions.show','transactions.edit']],
      ['Customers','users','res.index','customers',['res'=>'customers'],['customers.*']],
    ],
    'Catalog' => [
      ['Services','grid','res.index','services',['res'=>'services'],[]],
      ['Service Categories','tag','res.index','services',['res'=>'service_categories'],[]],
    ],
    'Finance' => [
      ['Accounts','wallet','res.index','finance',['res'=>'accounts'],['accounts.show']],
      ['Transfers & Cash Entries','swap','accounts.transfer','finance',[],[]],
      ['Expenses','trend','res.index','finance',['res'=>'expenses'],[]],
      ['Expense Categories','tag','res.index','finance',['res'=>'expense_categories'],[]],
      ['Provider Wallets','wallet','res.index','providers',['res'=>'providers'],['providers.*']],
      ['Daily Closing','clock','closing.index','closing',[],['closing.*']],
    ],
    'Inventory' => [
      ['Products & Stock','box','res.index','inventory',['res'=>'products'],['products.*']],
      ['Purchases','cart','purchases.index','inventory',[],['purchases.*']],
    ],
    'People' => [
      ['Employees','users','res.index','employees',['res'=>'employees'],[]],
      ['Attendance','calendar','attendance.index','employees',[],[]],
    ],
    'Insights' => [
      ['Reports','chart','reports.index','reports',[],['reports.*']],
      ['Notifications','bell','notifications',null,[],[]],
    ],
    'System' => [
      ['Settings & Backup','cog','settings.index','settings',[],['settings.*']],
      ['Activity Log','list','res.index','settings',['res'=>'logs'],[]],
    ],
  ];
  $ncount = count(\App\Services\NotificationService::all());
  $biz = \App\Models\Setting::get('business_name', 'Service Center');
  $isActive = function($route,$params,$also) {
    foreach ($also as $p) if (request()->routeIs($p)) return true;
    if ($route === 'res.index') return request()->route('res') === ($params['res'] ?? null);
    return request()->routeIs($route);
  };
@endphp
<a href="#content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 bg-white px-3 py-2 rounded-lg shadow">Skip to content</a>

{{-- mobile overlay --}}
<div x-show="side" x-cloak x-transition.opacity class="noprint fixed inset-0 z-30 bg-slate-900/50 backdrop-blur-sm lg:hidden" @click="side=false" aria-hidden="true"></div>

{{-- sidebar --}}
<aside class="noprint fixed inset-y-0 left-0 z-40 w-72 lg:w-64 flex flex-col bg-slate-900 text-slate-300 transition-transform duration-200 lg:translate-x-0" :class="side ? 'translate-x-0' : '-translate-x-full'" aria-label="Main navigation">
  <div class="h-16 shrink-0 flex items-center gap-3 px-5 border-b border-white/10">
    @if(\App\Models\Setting::get('business_logo'))<img src="{{ asset('storage/'.\App\Models\Setting::get('business_logo')) }}" class="h-9 w-9 rounded-lg object-cover bg-white" alt="">
    @else<div class="h-9 w-9 rounded-xl bg-indigo-500 text-white grid place-items-center font-bold">{{ strtoupper(mb_substr($biz,0,1)) }}</div>@endif
    <div class="min-w-0 leading-tight"><div class="text-sm font-semibold text-white truncate">{{ $biz }}</div><div class="text-[11px] text-slate-400">Service Center</div></div>
    <button class="lg:hidden ml-auto text-slate-400 hover:text-white" @click="side=false" aria-label="Close menu">@include('partials.icon',['n'=>'x'])</button>
  </div>
  <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
    @foreach($nav as $group => $items)
      @php $vis = collect($items)->filter(fn($i)=>!$i[3] || $u->hasPerm($i[3])); @endphp
      @if($vis->count())
      <div>
        <div class="px-3 mb-1.5 text-[10px] font-semibold uppercase tracking-widest text-slate-500">{{ $group }}</div>
        @foreach($vis as [$label,$icon,$route,$perm,$params,$also])
          @php $on = $isActive($route,$params,$also); @endphp
          <a href="{{ route($route,$params) }}" @if($on) aria-current="page" @endif
             class="group flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition {{ $on ? 'bg-indigo-500/15 text-white ring-1 ring-indigo-400/30' : 'hover:bg-white/5 hover:text-white' }}">
            <span class="{{ $on ? 'text-indigo-300' : 'text-slate-500 group-hover:text-slate-300' }}">@include('partials.icon',['n'=>$icon,'c'=>'w-[18px] h-[18px]'])</span>
            <span class="truncate">{{ $label }}</span>
            @if($route==='notifications' && $ncount)<span class="ml-auto bg-rose-500 text-white text-[11px] font-semibold rounded-full px-1.5 min-w-[20px] text-center">{{ $ncount }}</span>@endif
          </a>
        @endforeach
      </div>
      @endif
    @endforeach
  </nav>
  <div class="shrink-0 border-t border-white/10 p-3 flex items-center gap-3">
    <div class="h-9 w-9 rounded-full bg-indigo-500/20 text-indigo-200 grid place-items-center text-sm font-semibold">{{ strtoupper(mb_substr($u->name,0,1)) }}</div>
    <div class="min-w-0 leading-tight"><div class="text-sm text-white truncate">{{ $u->name }}</div><div class="text-xs text-slate-400 capitalize">{{ $u->role }}</div></div>
  </div>
</aside>

<div class="main lg:ml-64 min-h-full flex flex-col">
  <header class="noprint sticky top-0 z-20 h-16 bg-white/85 backdrop-blur border-b border-slate-200 px-3 sm:px-6 flex items-center gap-2 sm:gap-3">
    <button class="lg:hidden btn-sec !px-2.5" @click="side=true" aria-label="Open menu" :aria-expanded="side">@include('partials.icon',['n'=>'menu'])</button>
    <form action="{{ route('search') }}" role="search" class="flex-1 max-w-xl relative">
      <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">@include('partials.icon',['n'=>'search','c'=>'w-4 h-4'])</span>
      <input name="q" value="{{ request('q') }}" aria-label="Search" placeholder="Search customers, services, receipts…" class="input !pl-9 !bg-slate-100 !ring-0 focus:!bg-white focus:!ring-2">
    </form>
    <div class="ml-auto flex items-center gap-2">
      @if($u->hasPerm('transactions'))<a href="{{ route('transactions.create') }}" class="btn hidden sm:inline-flex">@include('partials.icon',['n'=>'plus','c'=>'w-4 h-4']) New Bill</a>@endif
      <a href="{{ route('notifications') }}" class="relative btn-sec !px-2.5" aria-label="Notifications ({{ $ncount }})">@include('partials.icon',['n'=>'bell'])@if($ncount)<span class="absolute -top-1.5 -right-1.5 bg-rose-500 text-white text-[10px] font-bold rounded-full px-1.5 min-w-[18px] text-center">{{ $ncount }}</span>@endif</a>
      <div class="relative">
        <button class="btn-sec !px-2.5" @click="user=!user" :aria-expanded="user" aria-haspopup="true" aria-label="Account menu"><span class="h-6 w-6 rounded-full bg-indigo-100 text-indigo-700 grid place-items-center text-xs font-bold">{{ strtoupper(mb_substr($u->name,0,1)) }}</span><span class="hidden md:inline max-w-[8rem] truncate">{{ $u->name }}</span>@include('partials.icon',['n'=>'chev','c'=>'w-3.5 h-3.5'])</button>
        <div x-show="user" x-cloak x-transition @click.outside="user=false" class="absolute right-0 mt-2 w-56 card !p-2 z-30">
          <div class="px-3 py-2 border-b border-slate-100 mb-1"><div class="text-sm font-semibold truncate">{{ $u->name }}</div><div class="text-xs text-slate-500 truncate">{{ $u->email }}</div></div>
          <form method="POST" action="{{ route('logout') }}">@csrf<button class="w-full flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-rose-600 hover:bg-rose-50">@include('partials.icon',['n'=>'logout','c'=>'w-4 h-4']) Log out</button></form>
        </div>
      </div>
    </div>
  </header>

  <main id="content" class="flex-1 w-full max-w-[1400px] mx-auto p-4 sm:p-6">
    @foreach(['ok'=>['bg-emerald-50 text-emerald-800 ring-emerald-200'],'err'=>['bg-rose-50 text-rose-800 ring-rose-200']] as $k=>[$cls])
      @if(session($k))<div x-data="{s:true}" x-show="s" x-transition role="alert" class="noprint mb-4 flex items-start gap-3 rounded-xl ring-1 px-4 py-3 text-sm {{ $cls }}"><div class="flex-1">{{ session($k) }}</div><button @click="s=false" aria-label="Dismiss" class="opacity-60 hover:opacity-100">@include('partials.icon',['n'=>'x','c'=>'w-4 h-4'])</button></div>@endif
    @endforeach
    @if($errors->any())<div role="alert" class="noprint mb-4 rounded-xl ring-1 ring-rose-200 bg-rose-50 text-rose-800 px-4 py-3 text-sm"><div class="font-semibold mb-1">Please fix the following:</div><ul class="list-disc ml-5 space-y-0.5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    @yield('content')
  </main>
  <footer class="noprint px-6 py-4 text-center text-xs text-slate-400">{{ $biz }} · {{ now()->format('d M Y') }}</footer>
</div>
@stack('scripts')
</body></html>
