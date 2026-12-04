@extends('layouts.app')
@section('title','Purchases')
@section('content')
<div class="flex flex-wrap items-center gap-3 mb-5"><div class="mr-auto"><h1>Purchases</h1><p class="text-sm text-slate-500">Stock bought and paid for from one of your accounts.</p></div><a class="btn" href="{{ route('purchases.create') }}">@include('partials.icon',['n'=>'plus','c'=>'w-4 h-4']) New Purchase</a></div>
<form class="card !p-3 mb-4 flex flex-wrap gap-3 items-end noprint"><div><label class="lbl" for="from">From</label><input id="from" type="date" name="from" value="{{ request('from') }}" class="input"></div><div><label class="lbl" for="to">To</label><input id="to" type="date" name="to" value="{{ request('to') }}" class="input"></div><button class="btn-sec">Filter</button></form>
<div class="card !p-0 overflow-hidden"><div class="overflow-x-auto"><table class="tbl tbl-stack"><thead><tr><th>Date</th><th>Bill no.</th><th>Items</th><th>Paid from</th><th class="text-right">Total</th><th></th></tr></thead>
@forelse($rows as $p)<tr><td data-label="Date">@d($p->date)</td><td data-label="Bill no.">{{ $p->invoice_no ?: '—' }}</td><td data-label="Items">{{ $p->items->count() }}</td><td data-label="Paid from">{{ $p->account->name ?? '' }}</td><td data-label="Total" class="text-right font-semibold">@inr($p->total)</td>
<td data-label="" class="text-right"><form method="POST" action="{{ route('purchases.destroy',$p) }}" onsubmit="return confirm('Delete / return this purchase? Stock and the payment will be reversed.')">@csrf @method('DELETE')<button class="btn-red btn-sm">Delete / Return</button></form></td></tr>
@empty<tr><td colspan="6" class="text-center text-slate-400 py-12">No purchases yet.</td></tr>@endforelse</table></div></div>
<div class="mt-4">{{ $rows->links() }}</div>
@endsection
