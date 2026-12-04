@extends('layouts.app')
@section('title','Transfers & Cash Entries')
@section('content')
<h1 class="mb-5">Transfers & Cash / Bank Entries</h1>
<div class="grid lg:grid-cols-2 gap-4">
<form method="POST" action="{{ route('accounts.transfer.store') }}" class="card space-y-2">@csrf
  <div class="font-semibold">Account-to-account transfer</div><p class="text-xs text-slate-500">Cash deposit to bank = Cash → Bank. Bank withdrawal = Bank → Cash. Transfers are not income or expense.</p>
  <div><label class="lbl">From</label><select name="from_account_id" class="input">@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }} (@inr($a->current_balance))</option>@endforeach</select></div>
  <div><label class="lbl">To</label><select name="to_account_id" class="input">@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div>
  <div class="grid grid-cols-2 gap-2"><div><label class="lbl">Amount</label><input type="number" step="0.01" name="amount" class="input" required></div><div><label class="lbl">Date</label><input type="date" name="date" value="{{ now()->toDateString() }}" class="input"></div></div>
  <div><label class="lbl">Note</label><input name="note" class="input"></div><button class="btn">Transfer</button></form>
<form method="POST" action="{{ route('accounts.manual') }}" class="card space-y-2">@csrf
  <div class="font-semibold">Manual entry (owner capital / drawings / correction)</div><p class="text-xs text-slate-500">Use for money added or taken by the owner, or opening corrections. Not counted as income or expense.</p>
  <div><label class="lbl">Account</label><select name="account_id" class="input">@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div>
  <div class="grid grid-cols-2 gap-2"><div><label class="lbl">Type</label><select name="direction" class="input"><option value="credit">Money in (deposit)</option><option value="debit">Money out (withdrawal)</option></select></div><div><label class="lbl">Amount</label><input type="number" step="0.01" name="amount" class="input" required></div></div>
  <div><label class="lbl">Date</label><input type="date" name="date" value="{{ now()->toDateString() }}" class="input"></div>
  <div><label class="lbl">Reason</label><input name="reason" class="input" required placeholder="e.g. Owner capital, Owner drawing"></div><button class="btn">Record entry</button></form>
</div>
<div class="card mt-4 overflow-x-auto"><div class="font-semibold text-sm mb-2">Recent transfers</div><table class="tbl"><tr><th>Date</th><th>From</th><th>To</th><th>Amount</th><th>Note</th></tr>
@foreach($recent as $t)<tr><td>@d($t->date)</td><td>{{ $t->from->name ?? '' }}</td><td>{{ $t->to->name ?? '' }}</td><td>@inr($t->amount)</td><td>{{ $t->note }}</td></tr>@endforeach</table></div>
@endsection
