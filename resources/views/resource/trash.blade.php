@extends('layouts.app')
@section('title','Trash')
@section('content')
<div class="flex items-center gap-3 mb-5"><h1 class="mr-auto">Trash · {{ $c['title'] }}</h1><a class="btn-sec" href="{{ route('res.index',$res) }}">Back</a></div>
<div class="card !p-0 overflow-x-auto"><table class="tbl tbl-stack"><thead><tr><th>Record</th><th>Deleted</th><th></th></tr></thead>
@forelse($rows as $r)<tr><td data-label="Record">{{ data_get($r, $c['columns'][0][1]) }} {{ data_get($r, $c['columns'][1][1] ?? 'id') }}</td><td data-label="Deleted">{{ $r->deleted_at }}</td><td data-label="" class="text-right"><form method="POST" action="{{ route('res.restore',[$res,$r->id]) }}">@csrf<button class="btn btn-sm">Restore</button></form></td></tr>
@empty<tr><td colspan="3" class="text-center text-slate-400 py-12">Trash is empty.</td></tr>@endforelse</table></div>
<div class="mt-4">{{ $rows->links() }}</div>
@endsection
