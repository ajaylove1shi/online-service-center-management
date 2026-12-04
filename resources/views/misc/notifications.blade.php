@extends('layouts.app')
@section('title','Notifications')
@section('content')
<h1 class="mb-5">Notifications & Reminders</h1>
<div class="space-y-2">@forelse($items as [$lvl,$txt,$url])<a href="{{ $url }}" class="card block hover:border-indigo-400 {{ $lvl==='danger'?'border-red-300 bg-red-50':($lvl==='warn'?'border-amber-300 bg-amber-50':'') }}">{{ $txt }}</a>@empty<div class="card text-slate-500">All clear - nothing needs attention.</div>@endforelse</div>
@endsection
