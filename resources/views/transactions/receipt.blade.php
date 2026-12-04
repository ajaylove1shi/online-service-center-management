@php
  $S = fn($k,$d=null)=>\App\Models\Setting::get($k,$d);
  $paper = $S('receipt_paper','a5'); $w = ['a4'=>'210mm','a5'=>'148mm','thermal'=>'80mm'][$paper] ?? '148mm';
@endphp
<!DOCTYPE html><html><head><meta charset="utf-8"><title>Receipt {{ $t->receipt_no }}</title>
<style>
  *{box-sizing:border-box} body{font-family:Arial,Helvetica,sans-serif;font-size:{{ $paper==='thermal'?'11px':'13px' }};color:#111;margin:0;background:#eee}
  .sheet{width:{{ $w }};max-width:100%;margin:10px auto;background:#fff;padding:{{ $paper==='thermal'?'6mm':'10mm' }};position:relative}
  h1{margin:0;font-size:{{ $paper==='thermal'?'15px':'20px' }}} table{width:100%;border-collapse:collapse} td,th{padding:4px 3px;text-align:left;vertical-align:top}
  .r{text-align:right} .b{border-top:1px solid #333} .hd{border-bottom:2px solid #111;padding-bottom:6px;margin-bottom:8px;display:flex;gap:10px;align-items:center}
  .wm{position:absolute;top:40%;left:15%;font-size:56px;color:rgba(200,0,0,.15);transform:rotate(-25deg);font-weight:bold;pointer-events:none}
  .tools{text-align:center;padding:8px} .tools button,.tools a{padding:6px 12px;margin:2px;cursor:pointer}
  @media print{body{background:#fff}.sheet{margin:0;width:100%}.tools{display:none}}
  @page{size:{{ $paper==='thermal'?'80mm auto':strtoupper($paper) }};margin:5mm}
</style></head><body>
<div class="tools"><button onclick="window.print()">Print / Save as PDF</button> <a href="{{ route('transactions.show',$t) }}">Back</a></div>
<div class="sheet">
  @if($duplicate)<div class="wm">DUPLICATE</div>@endif
  <div class="hd">@if($S('business_logo'))<img src="{{ asset('storage/'.$S('business_logo')) }}" style="height:46px">@endif
    <div><h1>{{ $S('business_name') }}</h1><div>{{ $S('business_address') }}</div><div>{{ $S('business_phone') }} {{ $S('business_email') }} @if($S('business_gstin')) · GSTIN: {{ $S('business_gstin') }}@endif</div></div></div>
  <table><tr><td><b>{{ $duplicate ? 'DUPLICATE RECEIPT' : 'RECEIPT / INVOICE' }}</b></td><td class="r">Receipt No: <b>{{ $t->receipt_no }}</b></td></tr>
  <tr><td>Customer: <b>{{ $t->party }}</b> {{ $t->customer->mobile ?? $t->walk_in_mobile }}@if($t->customer) <small>({{ $t->customer->code }})</small>@endif</td><td class="r">Date: {{ \Carbon\Carbon::parse($t->date)->format('d-m-Y') }}</td></tr></table>
  <table style="margin-top:8px"><tr class="b"><th>Service</th><th class="r">Qty</th><th class="r">Amount</th></tr>
    <tr><td>{{ $t->service->name }}@if($t->reference_no)<br><small>Ref: {{ $t->reference_no }}</small>@endif @foreach($t->extra() as $k=>$v)<br><small>{{ $k }}: {{ $v }}</small>@endforeach</td><td class="r">{{ $t->quantity }}</td><td class="r">@inr($t->service_charge)</td></tr>
    @if($t->additional_charge>0)<tr><td colspan="2">Additional charges</td><td class="r">@inr($t->additional_charge)</td></tr>@endif
    @if($t->portal_fee>0 && $S('show_portal_fee_on_receipt','1')=='1')<tr><td colspan="2">Government / portal fee</td><td class="r">@inr($t->portal_fee)</td></tr>@endif
    @if($t->gst_amount>0)<tr><td colspan="2">GST ({{ $S('gst_percent') }}%)</td><td class="r">@inr($t->gst_amount)</td></tr>@endif
    @if($t->discount>0)<tr><td colspan="2">Discount</td><td class="r">-@inr($t->discount)</td></tr>@endif
    <tr class="b"><td colspan="2"><b>Total</b></td><td class="r"><b>@inr($t->total)</b></td></tr>
    <tr><td colspan="2">Amount paid</td><td class="r">@inr($t->paid)</td></tr>
    <tr><td colspan="2"><b>Balance due</b></td><td class="r"><b>@inr($t->due)</b></td></tr></table>
  <div style="margin-top:6px">Payment: @forelse($t->payments->whereIn('type',['payment','advance_use']) as $p){{ ucfirst($p->method ?? $p->type) }} @inr($p->amount) ({{ \Carbon\Carbon::parse($p->date)->format('d-m-y') }})@if(!$loop->last), @endif @empty Unpaid @endforelse</div>
  <div>Status: <b>{{ strtoupper($t->status) }}</b> · Served by: {{ $t->user->name ?? '' }}</div>
  @if($S('receipt_terms'))<div style="margin-top:6px;font-size:.85em">{!! nl2br(e($S('receipt_terms'))) !!}</div>@endif
  <div style="margin-top:10px;text-align:center;border-top:1px dashed #666;padding-top:6px">{{ $S('receipt_footer') }}</div>
</div></body></html>
