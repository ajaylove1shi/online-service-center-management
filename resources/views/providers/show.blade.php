@extends('layouts.app')
@section('title',$p->name)
@section('content')
<div class="flex flex-wrap items-center gap-2 mb-3"><h1 class="mr-auto">{{ $p->name }}</h1><a class="btn-sec" href="{{ route('res.edit',['providers',$p->id]) }}">Edit</a><button class="btn-sec" onclick="window.print()">Print statement</button><a class="btn-sec" href="{{ route('res.index','providers') }}">Back</a></div>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-3 text-sm">
  <div class="card">Wallet balance<div class="text-xl font-bold {{ $p->isLow()?'text-red-600':'' }}">@inr($p->wallet_balance){{ $p->isLow()?' ⚠ low':'' }}</div></div>
  <div class="card">Total recharged<div class="text-lg font-bold">@inr($recharged)</div></div>
  <div class="card">Used on transactions<div class="text-lg font-bold">@inr($used)</div></div>
  <div class="card">Commission earned<div class="text-lg font-bold text-green-700">@inr($commission)</div></div></div>
<div class="grid lg:grid-cols-3 gap-4"><div class="lg:col-span-2 card p-0 overflow-x-auto">
  <table class="tbl"><tr><th>Date</th><th>Type</th><th>Note</th><th class="text-right">Credit</th><th class="text-right">Debit</th><th class="text-right">Balance</th></tr>
  @forelse($rows as $e)<tr class="{{ $e->reversed?'text-slate-400':'' }}"><td>@d($e->date)</td><td>{{ $e->type }}</td><td>@if($e->transaction)<a class="text-indigo-600" href="{{ route('transactions.show',$e->transaction) }}">{{ $e->note }}</a>@else{{ $e->note }}@endif</td><td class="text-right">{{ $e->direction=='credit'?number_format($e->amount,2):'' }}</td><td class="text-right">{{ $e->direction=='debit'?number_format($e->amount,2):'' }}</td><td class="text-right">{{ number_format($e->balance_after,2) }}</td></tr>
  @empty<tr><td colspan="6" class="text-center text-slate-400 py-6">No wallet activity.</td></tr>@endforelse</table></div>
<div class="space-y-4 noprint">
  <form method="POST" action="{{ route('providers.recharge',$p) }}" class="card space-y-2">@csrf<div class="font-semibold text-sm">Recharge wallet</div><p class="text-xs text-slate-500">Money moves from your business account into this wallet (not an expense).</p>
    <input type="number" step="0.01" name="amount" placeholder="Amount" class="input" required><select name="account_id" class="input">@foreach($accounts as $a)<option value="{{ $a->id }}">Pay from {{ $a->name }} (@inr($a->current_balance))</option>@endforeach</select>
    <input type="date" name="date" value="{{ now()->toDateString() }}" class="input"><input name="note" placeholder="Note / reference" class="input"><button class="btn w-full justify-center">Recharge</button></form>
  <form method="POST" action="{{ route('providers.adjust',$p) }}" class="card space-y-2">@csrf<div class="font-semibold text-sm">Balance adjustment</div>
    <select name="direction" class="input"><option value="credit">Add to wallet</option><option value="debit">Deduct from wallet</option></select><input type="number" step="0.01" name="amount" class="input" placeholder="Amount" required><input name="note" class="input" placeholder="Reason" required><button class="btn-sec w-full justify-center">Post adjustment</button></form>
</div></div><div class="mt-3">{{ $rows->links() }}</div>
@endsection
