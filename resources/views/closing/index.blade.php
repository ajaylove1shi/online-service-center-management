@extends('layouts.app')
@section('title','Daily Closing')
@section('content')
<div class="flex flex-wrap items-center gap-2 mb-3"><h1 class="mr-auto">Daily Closing</h1><form class="flex gap-2"><input type="date" name="date" value="{{ $date }}" class="input"><button class="btn">View</button></form></div>
<div class="grid lg:grid-cols-3 gap-4">
<div class="lg:col-span-2 card">@include('partials.closing_lines')</div>
<div class="space-y-4">
@if($closed)
  <div class="card border-green-300 bg-green-50 text-sm"><div class="font-semibold text-green-800">Day closed</div>Actual cash: @inr($closed->actual_cash)<br>Difference: <b class="{{ $closed->difference<0?'text-red-600':'' }}">@inr($closed->difference)</b> {{ $closed->difference<0?'(shortage)':($closed->difference>0?'(excess)':'') }}<br>By {{ $closed->closer->name ?? '' }}
    <div class="mt-2 flex gap-2"><a class="btn-sec btn-sm" href="{{ route('closing.show',$closed) }}">Statement</a>
    @if(auth()->user()->role==='admin')<form method="POST" action="{{ route('closing.reopen',$closed) }}" onsubmit="return confirm('Reopen this day?')">@csrf @method('DELETE')<button class="btn-red btn-sm">Reopen</button></form>@endif</div></div>
@else
  <form method="POST" action="{{ route('closing.store') }}" class="card space-y-2" x-data="{a:{{ $c['expected'] }}}">@csrf<input type="hidden" name="date" value="{{ $date }}">
    <div class="font-semibold text-sm">Close {{ \Carbon\Carbon::parse($date)->format('d M Y') }}</div>
    <div><label class="lbl">Actual cash in hand (count it)</label><input type="number" step="0.01" name="actual_cash" x-model.number="a" class="input" required></div>
    <div class="text-sm">Difference: <b :class="(a-{{ $c['expected'] }})<0?'text-red-600':''" x-text="'₹'+(a-{{ $c['expected'] }}).toFixed(2)"></b></div>
    <label class="flex gap-2 text-sm"><input type="checkbox" name="adjust" value="1"> Post the difference to a cash account</label>
    <select name="cash_account_id" class="input">@foreach($cashAccounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>
    <textarea name="notes" rows="2" class="input" placeholder="Notes"></textarea>
    <p class="text-xs text-slate-500">Closing locks the date: new money entries dated that day are blocked until an admin reopens it.</p><button class="btn w-full justify-center">Close day</button></form>
@endif
<div class="card overflow-x-auto"><div class="font-semibold text-sm mb-2">Previous closings</div><table class="tbl"><tr><th>Date</th><th>Actual</th><th>Diff</th></tr>
@foreach($history as $h)<tr><td><a class="text-indigo-600" href="{{ route('closing.show',$h) }}">@d($h->date)</a></td><td>@inr($h->actual_cash)</td><td class="{{ $h->difference<0?'text-red-600':'' }}">@inr($h->difference)</td></tr>@endforeach</table></div>
</div></div>
@endsection
