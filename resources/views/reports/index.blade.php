@extends('layouts.app')
@section('title','Reports')
@section('content')
<h1 class="mb-5">Reports</h1>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">@foreach($reports as $k=>[$t,$f])<a href="{{ route('reports.show',$k) }}" class="card hover:border-indigo-400"><div class="font-semibold">{{ $t }}</div><div class="text-xs text-slate-500">Filters: {{ $f ? implode(', ',$f) : 'none' }} · Print · CSV</div></a>@endforeach</div>
@endsection
