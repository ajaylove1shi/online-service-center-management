@extends('layouts.app')
@section('title', ($row ? 'Edit ' : 'Add ').$c['single'])
@section('content')
<div class="max-w-3xl mx-auto">
<a href="{{ route('res.index',$res) }}" class="text-sm text-slate-500 hover:text-slate-800">← {{ $c['title'] }}</a>
<h1 class="mt-1 mb-5">{{ $row ? 'Edit' : 'Add' }} {{ $c['single'] }}</h1>
<form method="POST" enctype="multipart/form-data" action="{{ $row ? route('res.update',[$res,$row->id]) : route('res.store',$res) }}" class="card grid sm:grid-cols-2 gap-x-5 gap-y-4">
@csrf @if($row) @method('PUT') @endif
@foreach($c['fields'] as $f)
  @continue($row && !empty($f['create_only']))
  @php $n=$f['name']; $t=$f['type'] ?? 'text'; $val = old($n, $row ? ($t==='password' ? '' : data_get($row,$n)) : (($f['default'] ?? null) === 'today' ? now()->toDateString() : ($f['default'] ?? ''))); $req = str_contains($f['rules'] ?? '', 'required') || ($t==='password' && !$row); @endphp
  <div class="{{ in_array($t,['textarea','perms']) ? 'sm:col-span-2' : '' }}">
    @if($t==='checkbox')
      <label class="flex items-center gap-2.5 text-sm font-medium text-slate-700 sm:mt-7"><input type="checkbox" name="{{ $n }}" value="1" {{ $val ? 'checked' : '' }} class="h-4 w-4 rounded text-indigo-600"> {{ $f['label'] }}</label>
    @else
      <label class="lbl" for="f_{{ $n }}">{{ $f['label'] }}@if($req)<span class="text-rose-500"> *</span>@endif</label>
      @if($t==='textarea')<textarea id="f_{{ $n }}" name="{{ $n }}" rows="3" class="input">{{ $val }}</textarea>
      @elseif($t==='select')
        <select id="f_{{ $n }}" name="{{ $n }}" class="input" @if($req) required @endif>@if(!empty($f['nullable']))<option value="">— none —</option>@endif
          @foreach($opts[$n] as $k=>$l)<option value="{{ $k }}" {{ (string)$val===(string)$k ? 'selected':'' }}>{{ $l }}</option>@endforeach</select>
      @elseif($t==='perms')
        @php $cur = old($n, $row?->permissions ?? []); @endphp
        <div class="grid sm:grid-cols-2 gap-2 rounded-xl bg-slate-50 p-3">@foreach(config('csc.permissions') as $k=>$l)<label class="text-sm flex gap-2 items-center"><input type="checkbox" name="{{ $n }}[]" value="{{ $k }}" {{ in_array($k,(array)$cur)?'checked':'' }} class="rounded text-indigo-600"> {{ $l }}</label>@endforeach</div>
        <p class="text-xs text-slate-500 mt-1.5">Leave all unchecked to use the role's default permissions.</p>
      @elseif($t==='file')<input id="f_{{ $n }}" type="file" name="{{ $n }}" class="input">@if($row && $val)<a class="link text-xs" target="_blank" href="{{ asset('storage/'.$val) }}">View current file</a>@endif
      @else<input id="f_{{ $n }}" type="{{ $t==='number' ? 'number' : $t }}" @if($t==='number')step="0.01" inputmode="decimal"@endif name="{{ $n }}" value="{{ $val }}" class="input" @if($req) required @endif>@endif
    @endif
  </div>
@endforeach
<div class="sm:col-span-2 flex flex-col-reverse sm:flex-row gap-2 pt-2 border-t border-slate-100"><a href="{{ route('res.index',$res) }}" class="btn-sec">Cancel</a><button class="btn sm:ml-auto">Save {{ $c['single'] }}</button></div>
</form></div>
@endsection
