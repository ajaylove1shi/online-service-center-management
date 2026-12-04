@extends('layouts.app')
@section('title','Attendance')
@section('content')
<div class="flex items-center gap-2 mb-3"><h1 class="mr-auto">Attendance</h1><form class="flex gap-2"><input type="date" name="date" value="{{ $date }}" class="input"><button class="btn">Go</button></form></div>
<form method="POST" action="{{ route('attendance.save') }}" class="card p-0 overflow-x-auto">@csrf<input type="hidden" name="date" value="{{ $date }}">
<table class="tbl"><tr><th>Employee</th><th>Status on @d($date)</th><th>Note</th><th>Present this month</th></tr>
@foreach($users as $u)@php $cur = $marks[$u->id]->status ?? 'present'; $mm = $month[$u->id] ?? collect(); @endphp
<tr><td>{{ $u->name }}</td><td><select name="status[{{ $u->id }}]" class="input !w-auto">@foreach(['present','absent','half','leave'] as $s)<option {{ $cur==$s?'selected':'' }}>{{ $s }}</option>@endforeach</select></td>
<td><input name="note[{{ $u->id }}]" value="{{ $marks[$u->id]->note ?? '' }}" class="input"></td><td>{{ $mm->where('status','present')->count() }} P / {{ $mm->where('status','absent')->count() }} A / {{ $mm->where('status','half')->count() }} H / {{ $mm->where('status','leave')->count() }} L</td></tr>@endforeach</table>
<div class="p-3"><button class="btn">Save attendance</button></div></form>
@endsection
