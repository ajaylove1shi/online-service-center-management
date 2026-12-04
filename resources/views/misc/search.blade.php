@extends('layouts.app')
@section('title','Search')
@section('content')
<h1 class="mb-5">Search results for "{{ $q }}"</h1>
<div class="grid lg:grid-cols-3 gap-4">
<div class="card"><div class="font-semibold text-sm mb-2">Customers</div>@forelse($cust as $c)<div><a class="text-indigo-600" href="{{ route('customers.show',$c) }}">{{ $c->name }}</a> <span class="text-xs text-slate-500">{{ $c->mobile }} · {{ $c->code }}</span></div>@empty<div class="text-slate-400 text-sm">None</div>@endforelse</div>
<div class="card"><div class="font-semibold text-sm mb-2">Services</div>@forelse($svc as $s)<div><a class="text-indigo-600" href="{{ route('res.edit',['services',$s->id]) }}">{{ $s->name }}</a> <span class="text-xs text-slate-500">{{ $s->code }}</span></div>@empty<div class="text-slate-400 text-sm">None</div>@endforelse</div>
<div class="card"><div class="font-semibold text-sm mb-2">Transactions</div>@forelse($tx as $t)<div><a class="text-indigo-600" href="{{ route('transactions.show',$t) }}">{{ $t->receipt_no }}</a> <span class="text-xs text-slate-500">{{ $t->party }} · @inr($t->total)</span></div>@empty<div class="text-slate-400 text-sm">None</div>@endforelse</div></div>
@endsection
