@extends('layouts.app')
@section('title',$a->name)
@section('content')
<div class="flex flex-wrap items-center gap-2 mb-3"><h1 class="mr-auto">{{ $a->name }} <span class="badge">{{ $a->type }}</span></h1>
  <a class="btn" href="{{ route('accounts.transfer') }}">Transfer</a><button class="btn-sec" onclick="window.print()">Print</button><a class="btn-sec" href="{{ route('res.index','accounts') }}">Back</a></div>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-3 text-sm">
  <div class="card">Current balance<div class="text-xl font-bold">@inr($a->current_balance)</div></div>
  <div class="card">Opening balance<div class="text-lg font-bold">@inr($a->opening_balance)</div></div>
  <div class="card">Total credits (all time)<div class="text-lg font-bold text-green-700">@inr($totalCr)</div></div>
  <div class="card">Total debits (all time)<div class="text-lg font-bold text-red-600">@inr($totalDr)</div></div></div>
<form class="card flex flex-wrap items-end gap-2 mb-3 noprint"><div><label class="lbl">From</label><input type="date" name="from" value="{{ request('from') }}" class="input"></div><div><label class="lbl">To</label><input type="date" name="to" value="{{ request('to') }}" class="input"></div><button class="btn">Filter</button>
  <div class="ml-auto text-sm">In range: <b class="text-green-700">@inr($cr)</b> in · <b class="text-red-600">@inr($dr)</b> out</div></form>
<div class="card p-0 overflow-x-auto"><table class="tbl"><tr><th>Date</th><th>Description</th><th class="text-right">Credit</th><th class="text-right">Debit</th><th class="text-right">Balance</th><th>By</th></tr>
@forelse($rows as $e)<tr class="{{ $e->reversed?'text-slate-400':'' }}"><td>@d($e->date)</td><td>{{ $e->description }}</td><td class="text-right">{{ $e->direction=='credit'?number_format($e->amount,2):'' }}</td><td class="text-right">{{ $e->direction=='debit'?number_format($e->amount,2):'' }}</td><td class="text-right">{{ number_format($e->balance_after,2) }}</td><td>{{ $e->user->name ?? '' }}</td></tr>
@empty<tr><td colspan="6" class="text-center text-slate-400 py-6">No entries.</td></tr>@endforelse</table></div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
