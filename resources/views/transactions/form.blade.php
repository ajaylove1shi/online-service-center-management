@extends('layouts.app')
@section('title', $t ? 'Edit Transaction' : 'New Transaction')
@section('content')
@php
  $svcMap = $services->mapWithKeys(fn($s)=>[$s->id=>['name'=>$s->name,'cat'=>$s->category->name ?? '','charge'=>(float)$s->default_charge,'fee'=>(float)$s->portal_fee,'cost'=>(float)$s->service_cost,'comm'=>(float)$s->commission,'provider'=>$s->provider_id,'fields'=>$s->fieldList(),'instr'=>$s->instructions,'variable'=>$s->pricing_type==='variable']]);
  $init = $t ? ['service_id'=>$t->service_id,'quantity'=>$t->quantity,'charge'=>(float)$t->service_charge,'fee'=>(float)$t->portal_fee,'add'=>(float)$t->additional_charge,'disc'=>(float)$t->discount,'cost'=>(float)$t->service_cost,'comm'=>(float)$t->commission,'gst'=>$t->gst_amount>0,'provider'=>$t->provider_id,'extra'=>$t->extra(),'cust'=>$t->customer_id,'custName'=>$t->customer?->name,'adv'=>0]
        : ['service_id'=>old('service_id',''),'quantity'=>1,'charge'=>0,'fee'=>0,'add'=>0,'disc'=>0,'cost'=>0,'comm'=>0,'gst'=>true,'provider'=>'','extra'=>[],'cust'=>$customer?->id,'custName'=>$customer?->name,'adv'=>(float)($customer->advance_balance ?? 0)];
@endphp
<h1 class="mb-5">{{ $t ? 'Edit '.$t->receipt_no : 'New Transaction' }}</h1>
<form method="POST" enctype="multipart/form-data" action="{{ $t ? route('transactions.update',$t) : route('transactions.store') }}" x-data="txForm()" class="grid lg:grid-cols-3 gap-4">
@csrf @if($t) @method('PUT') @endif
<div class="lg:col-span-2 space-y-4">
  <div class="card grid sm:grid-cols-2 gap-3">
    <div><label class="lbl">Date</label><input type="date" name="date" value="{{ old('date', $t->date ?? now()->toDateString()) }}" class="input" required></div>
    <div><label class="lbl">Status</label><select name="status" class="input">@foreach($statuses as $s)<option {{ old('status', $t->status ?? 'completed')==$s?'selected':'' }}>{{ $s }}</option>@endforeach</select></div>
    <div class="sm:col-span-2 relative">
      <label class="lbl">Customer (search by name / mobile / ID) - or leave empty for walk-in</label>
      <input type="hidden" name="customer_id" :value="cust">
      <div x-show="cust" class="flex items-center gap-2 bg-indigo-50 rounded-lg px-3 py-2 text-sm"><span x-text="custName"></span><span x-show="adv>0" class="badge !bg-green-100 !text-green-700" x-text="'Advance ₹'+adv"></span><button type="button" class="ml-auto text-red-600" @click="cust='';custName='';adv=0">remove</button></div>
      <div x-show="!cust"><input class="input" x-model="q" @input.debounce.300ms="search()" placeholder="Type to search customer...">
        <ul x-show="list.length" class="absolute z-10 bg-white border rounded-lg shadow w-full mt-1 max-h-56 overflow-auto"><template x-for="c in list" :key="c.id"><li class="px-3 py-2 hover:bg-indigo-50 cursor-pointer text-sm" @click="pick(c)"><span x-text="c.name"></span> <span class="text-slate-500" x-text="c.mobile+' · '+c.code"></span></li></template></ul>
        <div class="grid grid-cols-2 gap-2 mt-2"><input name="walk_in_name" value="{{ old('walk_in_name',$t->walk_in_name ?? '') }}" placeholder="Walk-in name (optional)" class="input"><input name="walk_in_mobile" value="{{ old('walk_in_mobile',$t->walk_in_mobile ?? '') }}" placeholder="Walk-in mobile (optional)" class="input"></div>
        <a href="{{ route('res.create','customers') }}" target="_blank" class="text-xs text-indigo-600">+ Register new customer (opens new tab)</a></div>
    </div>
    <div class="sm:col-span-2"><label class="lbl">Service</label>
      <select name="service_id" x-model="svc" @change="pickService()" class="input" required><option value="">-- select service --</option>
        @foreach($services->groupBy(fn($s)=>$s->category->name ?? 'Other') as $cat=>$list)<optgroup label="{{ $cat }}">@foreach($list as $s)<option value="{{ $s->id }}">{{ $s->code }} - {{ $s->name }}</option>@endforeach</optgroup>@endforeach</select>
      <p class="text-xs text-slate-500 mt-1" x-show="svcInfo().instr" x-text="svcInfo().instr"></p></div>
    <template x-for="f in (svcInfo().fields || [])" :key="f"><div><label class="lbl" x-text="f"></label><input class="input" :name="'extra['+f+']'" :value="extra[f] || ''"></div></template>
  </div>
  <div class="card grid sm:grid-cols-3 gap-3">
    <div><label class="lbl">Quantity</label><input type="number" min="1" name="quantity" x-model.number="qty" @input="recalcUnit()" class="input"></div>
    <div><label class="lbl">Service charge (total ₹)</label><input type="number" step="0.01" name="service_charge" x-model.number="charge" class="input"></div>
    <div><label class="lbl">Govt / portal fee (₹)</label><input type="number" step="0.01" name="portal_fee" x-model.number="fee" class="input"></div>
    <div><label class="lbl">Additional charges (₹)</label><input type="number" step="0.01" name="additional_charge" x-model.number="add" class="input"></div>
    <div><label class="lbl">Discount (₹)</label><input type="number" step="0.01" name="discount" x-model.number="disc" class="input"></div>
    <div><label class="lbl">Actual service cost (₹)</label><input type="number" step="0.01" name="service_cost" x-model.number="cost" class="input"></div>
    <div><label class="lbl">Commission earned (₹)</label><input type="number" step="0.01" name="commission" x-model.number="comm" class="input"></div>
    <div><label class="lbl">Deduct from provider wallet</label><select name="provider_id" x-model="provider" class="input"><option value="">-- none --</option>@foreach($providers as $id=>$n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
    <div><label class="lbl">Reference / application no.</label><input name="reference_no" value="{{ old('reference_no',$t->reference_no ?? '') }}" class="input"></div>
    <div><label class="lbl">Due date (if pending amount)</label><input type="date" name="due_date" value="{{ old('due_date',$t->due_date ?? '') }}" class="input"></div>
    @if(\App\Models\Setting::get('gst_enabled')=='1')<label class="flex items-center gap-2 text-sm mt-6"><input type="checkbox" name="apply_gst" value="1" x-model="gst"> Apply GST ({{ \App\Models\Setting::get('gst_percent') }}%)</label>@endif
    <div class="sm:col-span-3"><label class="lbl">Remarks</label><textarea name="remarks" rows="2" class="input">{{ old('remarks',$t->remarks ?? '') }}</textarea></div>
    <div class="sm:col-span-3"><label class="lbl">Supporting documents</label><input type="file" name="files[]" multiple class="input"></div>
  </div>
</div>
<div class="space-y-4">
  <div class="card text-sm space-y-1 lg:sticky lg:top-20">
    <div class="font-semibold mb-2">Bill summary</div>
    <div class="flex justify-between"><span>Service charge</span><span x-text="m(+charge)"></span></div>
    <div class="flex justify-between"><span>Additional</span><span x-text="m(+add)"></span></div>
    <div class="flex justify-between"><span>Portal fee</span><span x-text="m(+fee)"></span></div>
    <div class="flex justify-between" x-show="gstAmt>0"><span>GST</span><span x-text="m(gstAmt)"></span></div>
    <div class="flex justify-between text-red-600"><span>Discount</span><span x-text="'-'+m(+disc)"></span></div>
    <div class="flex justify-between font-bold text-lg border-t pt-2"><span>Total payable</span><span x-text="m(total)"></span></div>
    <div class="flex justify-between text-slate-500"><span>Your profit</span><span x-text="m(+charge + +add - +disc + +comm - +cost)"></span></div>
    @if(!$t)
    <div class="border-t pt-3 mt-2 space-y-2">
      <div class="font-semibold">Payment now</div>
      <label class="flex gap-2 items-center" x-show="cust && adv>0"><input type="checkbox" name="use_advance" value="1"> Use advance balance (<span x-text="m(adv)"></span>)</label>
      <div><label class="lbl">Amount received (₹)</label><input type="number" step="0.01" name="paid_amount" x-model.number="paid" class="input"></div>
      <div><label class="lbl">Received in account</label><select name="account_id" class="input"><option value="">--</option>@foreach($accounts as $a)<option value="{{ $a->id }}" {{ $a->type==='cash'?'selected':'' }}>{{ $a->name }} ({{ $a->type }})</option>@endforeach</select></div>
      <div><label class="lbl">Payment reference / UTR</label><input name="payment_ref" class="input"></div>
      <div class="flex justify-between font-semibold"><span>Pending</span><span :class="pending>0?'text-red-600':''" x-text="m(pending)"></span></div>
      <p class="text-xs text-slate-500" x-show="pending>0 && !cust">Walk-in customers should pay in full; register the customer to keep credit.</p>
    </div>
    @endif
    <button class="btn w-full justify-center mt-3">{{ $t ? 'Update Transaction' : 'Save Transaction' }}</button>
  </div>
</div>
</form>
@push('scripts')
<script>
window.SVC = @json($svcMap); window.TXI = @json($init); window.GSTPCT = {{ (float) \App\Models\Setting::get('gst_percent', 18) }}; window.GSTON = {{ \App\Models\Setting::get('gst_enabled')=='1' ? 'true' : 'false' }}; window.EDIT = {{ $t ? 'true' : 'false' }};
function txForm(){ const i = window.TXI; return {
  svc: String(i.service_id || ''), qty: i.quantity, charge: i.charge, fee: i.fee, add: i.add, disc: i.disc, cost: i.cost, comm: i.comm, gst: i.gst, provider: i.provider || '',
  extra: i.extra || {}, cust: i.cust || '', custName: i.custName || '', adv: i.adv || 0, q: '', list: [], paid: 0,
  svcInfo(){ return window.SVC[this.svc] || {}; },
  pickService(){ const s = this.svcInfo(); if(!s.name) return; this.provider = s.provider || ''; this.fee = s.fee; this.recalcUnit(); },
  recalcUnit(){ const s = this.svcInfo(); if(!s.name || window.EDIT && false) return; this.charge = +(s.charge * this.qty).toFixed(2); this.cost = +(s.cost * this.qty).toFixed(2); this.comm = +(s.comm * this.qty).toFixed(2); },
  get gstAmt(){ return (window.GSTON && this.gst) ? Math.max(+this.charge + +this.add - +this.disc, 0) * window.GSTPCT / 100 : 0; },
  get total(){ return +this.charge + +this.fee + +this.add + this.gstAmt - +this.disc; },
  get pending(){ return Math.max(this.total - (+this.paid||0), 0); },
  m(v){ return '₹' + (+v).toFixed(2); },
  async search(){ if(this.q.length < 2){ this.list = []; return; } this.list = await (await fetch('{{ route('api.customers') }}?q=' + encodeURIComponent(this.q))).json(); },
  pick(c){ this.cust = c.id; this.custName = c.name + ' (' + c.mobile + ')'; this.adv = +c.advance_balance; this.list = []; this.q = ''; }
}; }
</script>
@endpush
@endsection
