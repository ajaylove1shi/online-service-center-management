@extends('layouts.app')
@section('title','Closing statement')
@section('content')
<div class="flex items-center gap-2 mb-3"><h1 class="mr-auto">Closing statement - @d($cl->date)</h1><button class="btn-sec" onclick="window.print()">Print</button><a class="btn-sec" href="{{ route('closing.index') }}">Back</a></div>
<div class="card max-w-xl">@include('partials.closing_lines')
<table class="tbl mt-3"><tr><td>Actual cash counted</td><td class="text-right">@inr($cl->actual_cash)</td></tr><tr class="font-bold"><td>Difference (shortage if negative)</td><td class="text-right {{ $cl->difference<0?'text-red-600':'' }}">@inr($cl->difference)</td></tr></table>
@if($cl->notes)<p class="text-sm mt-2">Notes: {{ $cl->notes }}</p>@endif<p class="text-xs text-slate-500 mt-2">Closed by {{ $cl->closer->name ?? '' }} on {{ $cl->created_at }}. Figures above are recalculated live; the stored closing snapshot is the amounts at closing time.</p></div>
@endsection
