@extends('layouts.app')
@section('title','Stock - '.$p->name)
@section('content')
<div class="flex items-center mb-3"><h1 class="mr-auto">{{ $p->name }} - stock <span class="{{ $p->isLow()?'text-red-600':'' }}">{{ (float)$p->stock }} {{ $p->unit }}</span></h1><a class="btn-sec" href="{{ route('res.index','products') }}">Back</a></div>
<div class="grid lg:grid-cols-3 gap-4"><form method="POST" action="{{ route('products.stock.move',$p) }}" class="card space-y-2 h-fit">@csrf
  <select name="type" class="input"><option value="in">Stock in</option><option value="out">Stock out (used / sold)</option><option value="adjust">Set exact stock (adjustment)</option></select>
  <input type="number" step="0.01" name="qty" class="input" placeholder="Quantity" required><input type="date" name="date" value="{{ now()->toDateString() }}" class="input"><input name="note" class="input" placeholder="Note"><button class="btn w-full justify-center">Save</button></form>
  <div class="lg:col-span-2 card p-0 overflow-x-auto"><table class="tbl"><tr><th>Date</th><th>Type</th><th>Qty</th><th>Note</th></tr>@foreach($moves as $m)<tr><td>@d($m->date)</td><td>{{ $m->type }}</td><td>{{ (float)$m->qty }}</td><td>{{ $m->note }}</td></tr>@endforeach</table></div></div>
@endsection
