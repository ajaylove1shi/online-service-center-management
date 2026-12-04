@extends('layouts.app')
@section('title','New Purchase')
@section('content')
<div class="max-w-4xl mx-auto">
<a href="{{ route('purchases.index') }}" class="text-sm text-slate-500 hover:text-slate-800">← Purchases</a><h1 class="mt-1 mb-5">New Purchase</h1>
<form method="POST" action="{{ route('purchases.store') }}" x-data="{rows:[{product_id:'',qty:1,rate:0}], get total(){return this.rows.reduce((a,r)=>a+(+r.qty||0)*(+r.rate||0),0)}}" class="space-y-4">@csrf
  <div class="card grid sm:grid-cols-3 gap-4">
    <div><label class="lbl" for="date">Date</label><input id="date" type="date" name="date" value="{{ now()->toDateString() }}" class="input" required></div>
    <div><label class="lbl" for="inv">Bill / invoice no.</label><input id="inv" name="invoice_no" class="input"></div>
    <div><label class="lbl" for="acc">Paid from account</label><select id="acc" name="account_id" class="input" required>@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }} (@inr($a->current_balance))</option>@endforeach</select></div>
  </div>
  <div class="card space-y-3"><div class="card-title !mb-0">Items</div>
    <template x-for="(r,i) in rows" :key="i"><div class="grid grid-cols-2 sm:grid-cols-12 gap-3 items-end rounded-xl bg-slate-50 p-3">
      <div class="col-span-2 sm:col-span-5"><label class="lbl">Product</label><select :name="'items['+i+'][product_id]'" x-model="r.product_id" class="input" required><option value="">Select…</option>@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }} ({{ $p->unit }})</option>@endforeach</select></div>
      <div class="sm:col-span-2"><label class="lbl">Qty</label><input type="number" step="0.01" inputmode="decimal" :name="'items['+i+'][qty]'" x-model="r.qty" class="input"></div>
      <div class="sm:col-span-2"><label class="lbl">Rate (₹)</label><input type="number" step="0.01" inputmode="decimal" :name="'items['+i+'][rate]'" x-model="r.rate" class="input"></div>
      <div class="sm:col-span-2 text-sm font-semibold sm:pb-2" x-text="'₹'+((+r.qty||0)*(+r.rate||0)).toFixed(2)"></div>
      <div class="sm:col-span-1 text-right"><button type="button" class="btn-sec btn-sm" @click="rows.splice(i,1)" x-show="rows.length>1" aria-label="Remove item">✕</button></div></div></template>
    <button type="button" class="btn-sec btn-sm" @click="rows.push({product_id:'',qty:1,rate:0})">+ Add item</button></div>
  <div class="card flex flex-col sm:flex-row sm:items-center gap-4"><div class="flex-1"><label class="lbl" for="note">Note</label><input id="note" name="note" class="input"></div>
    <div class="sm:text-right"><div class="text-xs text-slate-500">Total payable</div><div class="text-2xl font-bold" x-text="'₹'+total.toFixed(2)"></div></div><button class="btn">Save purchase</button></div>
</form></div>
@endsection
