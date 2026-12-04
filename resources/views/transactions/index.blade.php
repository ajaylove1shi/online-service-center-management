@extends('layouts.app')
@section('title','Transactions')
@section('content')
<div class="flex flex-wrap items-center gap-3 mb-5"><h1 class="mr-auto">Transactions</h1><a class="btn" href="{{ route('transactions.create') }}">@include('partials.icon',['n'=>'plus','c'=>'w-4 h-4']) New Transaction</a></div>
<form class="card mb-4 grid grid-cols-2 md:grid-cols-4 lg:grid-cols-8 gap-3 noprint">
  <div class="col-span-2"><label class="lbl">Search</label><input name="q" value="{{ request('q') }}" class="input" placeholder="Receipt, name, mobile, ref"></div>
  <div><label class="lbl">From</label><input type="date" name="from" value="{{ request('from') }}" class="input"></div>
  <div><label class="lbl">To</label><input type="date" name="to" value="{{ request('to') }}" class="input"></div>
  <div><label class="lbl">Status</label><select name="status" class="input"><option value="">All</option>@foreach($statuses as $s)<option {{ request('status')==$s?'selected':'' }}>{{ $s }}</option>@endforeach</select></div>
  <div><label class="lbl">Service</label><select name="service_id" class="input"><option value="">All</option>@foreach($services as $id=>$n)<option value="{{ $id }}" {{ request('service_id')==$id?'selected':'' }}>{{ $n }}</option>@endforeach</select></div>
  <div><label class="lbl">Operator</label><select name="user_id" class="input"><option value="">All</option>@foreach($users as $id=>$n)<option value="{{ $id }}" {{ request('user_id')==$id?'selected':'' }}>{{ $n }}</option>@endforeach</select></div>
  <div class="flex items-end gap-2"><label class="text-sm flex gap-1 items-center"><input type="checkbox" name="pending" value="1" {{ request('pending')?'checked':'' }}> Due only</label><button class="btn">Filter</button></div>
</form>
<div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-4 text-sm text-slate-500">
  <div class="card">Bills<div class="text-lg font-bold">{{ $sum->n }}</div></div><div class="card">Billed<div class="text-lg font-bold">@inr($sum->total)</div></div>
  <div class="card">Paid<div class="text-lg font-bold text-green-700">@inr($sum->paid)</div></div><div class="card">Due<div class="text-lg font-bold text-amber-700">@inr($sum->due)</div></div>
  <div class="card">Profit<div class="text-lg font-bold">@inr($sum->profit)</div></div>
</div>
<form method="POST" action="{{ route('transactions.bulk') }}" class="card !p-0 overflow-hidden">@csrf
  <div class="px-3 py-2 border-b flex gap-2 items-center noprint"><select name="status" class="input !w-auto"><option>pending</option><option>processing</option><option>completed</option></select><button class="btn-sec btn-sm">Set status for selected</button></div>
  <div class="overflow-x-auto"><table class="tbl tbl-stack"><thead><tr><th class="w-10"></th>@foreach(['date'=>'Date','receipt_no'=>'Receipt'] as $k=>$l)<th><a href="{{ request()->fullUrlWithQuery(['sort'=>$k,'dir'=>request('dir')=='asc'?'desc':'asc']) }}">{{ $l }}</a></th>@endforeach<th>Customer</th><th>Service</th><th>Total</th><th>Paid</th><th>Due</th><th>Status</th><th>Operator</th><th></th></tr></thead><tbody>
  @forelse($rows as $t)
  <tr class="{{ $t->isValid() ? '' : 'opacity-60' }}"><td data-label=""><input type="checkbox" name="ids[]" value="{{ $t->id }}"></td><td data-label="Date">@d($t->date)</td><td data-label="Receipt"><a class="text-indigo-600 font-medium" href="{{ route('transactions.show',$t) }}">{{ $t->receipt_no }}</a></td>
    <td data-label="Customer">{{ $t->party }}</td><td data-label="Service">{{ $t->service->name ?? '' }}</td><td data-label="Total">@inr($t->total)</td><td data-label="Paid">@inr($t->paid)</td><td data-label="Due" class="{{ $t->due>0?'text-red-600 font-semibold':'' }}">@inr($t->due)</td>
    <td data-label="Status"><span class="badge {{ ['completed'=>'!bg-green-100 !text-green-700','pending'=>'!bg-amber-100 !text-amber-700','processing'=>'!bg-blue-100 !text-blue-700','failed'=>'!bg-red-100 !text-red-700','cancelled'=>'!bg-slate-200'][$t->status] ?? '' }}">{{ $t->status }}</span></td>
    <td data-label="Operator">{{ $t->user->name ?? '' }}</td><td data-label="" class="noprint"><a class="btn-sec btn-sm" href="{{ route('transactions.receipt',$t) }}" target="_blank">Receipt</a></td></tr>
  @empty<tr><td colspan="11" class="text-center text-slate-400 py-6">No transactions.</td></tr>@endforelse</tbody></table></div>
</form>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
