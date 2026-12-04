@extends('layouts.app')
@section('title', $t->receipt_no)
@section('content')
<div class="flex flex-wrap items-center gap-2 mb-3">
  <h1 class="mr-auto">{{ $t->receipt_no }} <span class="badge">{{ $t->status }}</span></h1>
  <a class="btn-sec" target="_blank" href="{{ route('transactions.receipt',$t) }}">Print Receipt</a>
  <a class="btn-sec" target="_blank" href="{{ route('transactions.receipt',[$t,'duplicate'=>1]) }}">Duplicate Receipt</a>
  @if($t->isValid())<a class="btn-sec" href="{{ route('transactions.edit',$t) }}">Edit</a>@endif
  <a class="btn-sec" href="{{ route('transactions.index') }}">Back</a>
</div>
<div class="grid lg:grid-cols-3 gap-4">
<div class="lg:col-span-2 space-y-4">
  <div class="card grid sm:grid-cols-2 gap-2 text-sm">
    <div><span class="text-slate-500">Customer:</span> @if($t->customer)<a class="text-indigo-600" href="{{ route('customers.show',$t->customer) }}">{{ $t->customer->name }}</a> ({{ $t->customer->mobile }})@else {{ $t->party }} {{ $t->walk_in_mobile }}@endif</div>
    <div><span class="text-slate-500">Date:</span> @d($t->date) · Operator: {{ $t->user->name ?? '-' }}</div>
    <div><span class="text-slate-500">Service:</span> {{ $t->service->name ?? '' }} <span class="text-slate-400">({{ $t->service->category->name ?? '' }})</span> × {{ $t->quantity }}</div>
    <div><span class="text-slate-500">Reference:</span> {{ $t->reference_no ?: '-' }} · Provider: {{ $t->provider->name ?? '-' }}</div>
    @foreach($t->extra() as $k=>$v)<div><span class="text-slate-500">{{ $k }}:</span> {{ $v }}</div>@endforeach
    @if($t->remarks)<div class="sm:col-span-2"><span class="text-slate-500">Remarks:</span> {{ $t->remarks }}</div>@endif
    @if($t->cancel_reason)<div class="sm:col-span-2 text-red-600">{{ ucfirst($t->status) }} on @d($t->cancelled_at): {{ $t->cancel_reason }}</div>@endif
  </div>
  <div class="card overflow-x-auto"><table class="tbl">
    <tr><td>Service charge</td><td class="text-right">@inr($t->service_charge)</td><td>Service cost</td><td class="text-right">@inr($t->service_cost)</td></tr>
    <tr><td>Additional charges</td><td class="text-right">@inr($t->additional_charge)</td><td>Commission</td><td class="text-right">@inr($t->commission)</td></tr>
    <tr><td>Portal / govt fee</td><td class="text-right">@inr($t->portal_fee)</td><td>Profit</td><td class="text-right font-semibold">@inr($t->profit)</td></tr>
    <tr><td>GST</td><td class="text-right">@inr($t->gst_amount)</td><td>Discount</td><td class="text-right">@inr($t->discount)</td></tr>
    <tr class="font-bold bg-slate-50"><td>Total payable</td><td class="text-right">@inr($t->total)</td><td>Paid / Pending</td><td class="text-right">@inr($t->paid) / <span class="{{ $t->due>0?'text-red-600':'' }}">@inr($t->due)</span></td></tr></table></div>
  <div class="card overflow-x-auto"><div class="font-semibold text-sm mb-2">Payment history</div>
    <table class="tbl"><tr><th>Date</th><th>Type</th><th>Account</th><th>Amount</th><th>Reference / note</th><th>By</th></tr>
    @forelse($t->payments as $p)<tr><td>@d($p->date)</td><td>{{ str_replace('_',' ',$p->type) }}</td><td>{{ $p->account->name ?? '-' }}</td><td class="{{ in_array($p->type,['refund','advance_refund'])?'text-red-600':'' }}">@inr($p->amount)</td><td>{{ $p->reference }} {{ $p->note }}</td><td>{{ $p->user->name ?? '' }}</td></tr>
    @empty<tr><td colspan="6" class="text-slate-400">No payments yet.</td></tr>@endforelse</table></div>
  <div class="card"><div class="font-semibold text-sm mb-2">Attachments</div>
    @foreach($t->attachments as $a)<div class="flex gap-2 text-sm py-1"><a class="text-indigo-600" target="_blank" href="{{ asset('storage/'.$a->path) }}">{{ $a->name }}</a>
      <form method="POST" action="{{ route('attachments.destroy',$a) }}" class="ml-auto">@csrf @method('DELETE')<button class="text-red-600 text-xs" onclick="return confirm('Remove file?')">remove</button></form></div>@endforeach
    <form method="POST" enctype="multipart/form-data" action="{{ route('transactions.attach',$t) }}" class="flex gap-2 mt-2">@csrf<input type="file" name="files[]" multiple class="input" required><button class="btn">Upload</button></form></div>
</div>
<div class="space-y-4 noprint">
  @if($t->isValid())
  @if($t->due>0)
  <form method="POST" action="{{ route('transactions.pay',$t) }}" class="card space-y-2">@csrf<div class="font-semibold text-sm">Collect payment (due @inr($t->due))</div>
    <input type="number" step="0.01" name="amount" value="{{ $t->due }}" class="input" required>
    <select name="account_id" class="input">@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }} ({{ $a->type }})</option>@endforeach</select>
    <input type="date" name="date" value="{{ now()->toDateString() }}" class="input"><input name="reference" placeholder="Reference / UTR" class="input"><button class="btn w-full justify-center">Receive</button></form>
  @if($t->customer && $t->customer->advance_balance>0)<form method="POST" action="{{ route('transactions.advance',$t) }}" class="card">@csrf<button class="btn-sec w-full justify-center">Adjust from advance (@inr($t->customer->advance_balance))</button></form>@endif
  @endif
  <form method="POST" action="{{ route('transactions.status',$t) }}" class="card space-y-2">@csrf<div class="font-semibold text-sm">Service status</div>
    <select name="status" class="input">@foreach(['pending','processing','completed'] as $s)<option {{ $t->status==$s?'selected':'' }}>{{ $s }}</option>@endforeach</select>
    <input name="reference_no" value="{{ $t->reference_no }}" placeholder="Application / ref no." class="input"><button class="btn-sec w-full justify-center">Update status</button></form>
  @if($t->paid>0)
  <form method="POST" action="{{ route('transactions.refund',$t) }}" class="card space-y-2">@csrf<div class="font-semibold text-sm">Partial refund (reduces the bill)</div>
    <input type="number" step="0.01" max="{{ $t->paid }}" name="amount" placeholder="Amount" class="input" required>
    <select name="refund_to" class="input">@foreach($accounts as $a)<option value="account:{{ $a->id }}">Pay from {{ $a->name }}</option>@endforeach @if($t->customer_id)<option value="advance">Credit to customer advance</option>@endif</select>
    <input name="reason" placeholder="Reason" class="input" required><button class="btn-sec w-full justify-center">Refund</button></form>
  @endif
  <form method="POST" action="{{ route('transactions.cancel',$t) }}" class="card space-y-2" onsubmit="return confirm('Cancel this transaction? Dues, provider deduction and payments will be reversed.')">@csrf<div class="font-semibold text-sm text-red-700">Cancel / mark failed</div>
    <select name="status" class="input"><option value="cancelled">Cancelled</option><option value="failed">Failed</option></select>
    @if($t->paid>0)<select name="refund_to" class="input">@foreach($accounts as $a)<option value="account:{{ $a->id }}">Refund paid amount from {{ $a->name }}</option>@endforeach @if($t->customer_id)<option value="advance">Keep as customer advance</option>@endif</select>@endif
    <input name="reason" placeholder="Reason" class="input" required><button class="btn-red w-full justify-center">Cancel transaction</button></form>
  @endif
  @if(auth()->user()->role==='admin')<form method="POST" action="{{ route('transactions.destroy',$t) }}" onsubmit="return confirm('Delete (soft) this transaction?')">@csrf @method('DELETE')<button class="text-xs text-red-600">Delete record</button></form>@endif
</div></div>
@endsection
