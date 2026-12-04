@extends('layouts.app')
@section('title',$c->name)
@section('content')
<div class="flex flex-wrap items-center gap-2 mb-3">
  <h1 class="mr-auto">{{ $c->name }} <span class="text-slate-400 text-sm">{{ $c->code }} · {{ $c->mobile }}</span></h1>
  <a class="btn" href="{{ route('transactions.create',['customer'=>$c->id]) }}">+ New Bill</a>
  <a class="btn-sec" href="{{ route('res.edit',['customers',$c->id]) }}">Edit</a>
  <button class="btn-sec" onclick="window.print()">Print Statement</button>
  <a class="btn-sec" href="{{ route('res.index','customers') }}">Back</a>
</div>
<div class="grid grid-cols-2 lg:grid-cols-5 gap-3 mb-4 text-sm">
  <div class="card">Total billed<div class="text-lg font-bold">@inr($spent)</div></div>
  <div class="card">Payments received<div class="text-lg font-bold text-green-700">@inr($received)</div></div>
  <div class="card">Outstanding<div class="text-lg font-bold text-red-600">@inr($outstanding)</div></div>
  <div class="card">Advance balance<div class="text-lg font-bold text-indigo-700">@inr($c->advance_balance)</div></div>
  <div class="card">Address<div class="text-xs">{{ $c->address ?: '-' }}<br>{{ $c->email }}</div></div>
</div>
<div class="grid lg:grid-cols-3 gap-4">
<div class="lg:col-span-2 space-y-4">
  <div class="card overflow-x-auto"><div class="font-semibold text-sm mb-2">Account ledger (positive balance = customer owes, negative = advance)</div>
    <table class="tbl"><tr><th>Date</th><th>Particulars</th><th class="text-right">Debit (billed / refund)</th><th class="text-right">Credit (received)</th><th class="text-right">Balance</th></tr>
    @forelse($ledger as $r)<tr><td>@d($r['date'])</td><td>@if($r['url'])<a class="text-indigo-600" href="{{ $r['url'] }}">{{ $r['desc'] }}</a>@else{{ $r['desc'] }}@endif</td><td class="text-right">{{ $r['debit']?number_format($r['debit'],2):'' }}</td><td class="text-right">{{ $r['credit']?number_format($r['credit'],2):'' }}</td><td class="text-right font-medium">{{ number_format($r['balance'],2) }}</td></tr>
    @empty<tr><td colspan="5" class="text-slate-400">No activity yet.</td></tr>@endforelse</table></div>
  <div class="card overflow-x-auto"><div class="font-semibold text-sm mb-2">Open dues</div>
    <table class="tbl"><tr><th>Receipt</th><th>Date</th><th>Due date</th><th class="text-right">Due</th></tr>
    @forelse($dues as $t)<tr><td><a class="text-indigo-600" href="{{ route('transactions.show',$t) }}">{{ $t->receipt_no }}</a></td><td>@d($t->date)</td><td class="{{ $t->due_date && $t->due_date<now()->toDateString()?'text-red-600 font-semibold':'' }}">@d($t->due_date)</td><td class="text-right">@inr($t->due)</td></tr>
    @empty<tr><td colspan="4" class="text-slate-400">No pending dues.</td></tr>@endforelse</table></div>
</div>
<div class="space-y-4 noprint">
  <form method="POST" action="{{ route('customers.collect',$c) }}" class="card space-y-2">@csrf<div class="font-semibold text-sm">Collect payment against dues</div>
    <input type="number" step="0.01" name="amount" value="{{ $outstanding ?: '' }}" placeholder="Amount" class="input" required>
    <select name="account_id" class="input">@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }} ({{ $a->type }})</option>@endforeach</select>
    <input type="date" name="date" value="{{ now()->toDateString() }}" class="input"><input name="reference" placeholder="Reference / UTR" class="input">
    <p class="text-xs text-slate-500">Applied to the oldest bills first; any extra becomes advance.</p><button class="btn w-full justify-center">Collect</button></form>
  <form method="POST" action="{{ route('customers.advance',$c) }}" class="card space-y-2">@csrf<div class="font-semibold text-sm">Receive advance deposit</div>
    <input type="number" step="0.01" name="amount" class="input" placeholder="Amount" required>
    <select name="account_id" class="input">@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>
    <input type="date" name="date" value="{{ now()->toDateString() }}" class="input"><button class="btn-sec w-full justify-center">Add advance</button></form>
  <form method="POST" action="{{ route('customers.note',$c) }}" class="card space-y-2">@csrf<div class="font-semibold text-sm">Notes / payment reminder</div>
    <textarea name="notes" rows="3" class="input">{{ $c->notes }}</textarea><button class="btn-sec w-full justify-center">Save note</button></form>
  <div class="card"><div class="font-semibold text-sm mb-2">Documents</div>
    @foreach($attachments as $a)<div class="flex gap-2 text-sm py-1"><a class="text-indigo-600" target="_blank" href="{{ asset('storage/'.$a->path) }}">{{ $a->name }}</a>
      <form method="POST" action="{{ route('attachments.destroy',$a) }}" class="ml-auto">@csrf @method('DELETE')<button class="text-red-600 text-xs">remove</button></form></div>@endforeach
    <form method="POST" enctype="multipart/form-data" action="{{ route('customers.attach',$c) }}" class="mt-2 space-y-2">@csrf<input type="file" name="files[]" multiple class="input" required><button class="btn-sec w-full justify-center">Upload</button></form></div>
</div></div>
<div class="card mt-4 overflow-x-auto"><div class="font-semibold text-sm mb-2">Recent transactions</div>
  <table class="tbl"><tr><th>Date</th><th>Receipt</th><th>Service</th><th>Total</th><th>Paid</th><th>Due</th><th>Status</th></tr>
  @foreach($recent as $t)<tr><td>@d($t->date)</td><td><a class="text-indigo-600" href="{{ route('transactions.show',$t) }}">{{ $t->receipt_no }}</a></td><td>{{ $t->service->name ?? '' }}</td><td>@inr($t->total)</td><td>@inr($t->paid)</td><td>@inr($t->due)</td><td>{{ $t->status }}</td></tr>@endforeach</table></div>
@endsection
