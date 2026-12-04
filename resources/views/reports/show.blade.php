@extends('layouts.app')
@section('title',$title)
@section('content')
<div class="flex flex-wrap items-center gap-2 mb-3 noprint"><h1 class="mr-auto">{{ $title }}</h1>
  <a class="btn-sec" href="{{ request()->fullUrlWithQuery(['export'=>'csv']) }}">Export CSV (Excel)</a><button class="btn-sec" onclick="window.print()">Print / PDF</button><a class="btn-sec" href="{{ route('reports.index') }}">All reports</a></div>
<form class="card mb-3 flex flex-wrap items-end gap-2 noprint">
  @if(in_array('range',$filters))<div><label class="lbl">From</label><input type="date" name="from" value="{{ $from }}" class="input"></div><div><label class="lbl">To</label><input type="date" name="to" value="{{ $to }}" class="input"></div>@endif
  @php $sel = fn($name,$label,$opts)=>in_array($name,$filters) ? '<div><label class="lbl">'.$label.'</label><select name="'.$name.'_id" class="input"><option value="">All</option>'.collect($opts)->map(fn($n,$i)=>'<option value="'.$i.'" '.(request($name.'_id')==$i?'selected':'').'>'.e($n).'</option>')->implode('').'</select></div>' : ''; @endphp
  {!! $sel('service','Service',$services) !!}{!! $sel('category','Category',$categories) !!}{!! $sel('customer','Customer',$customers) !!}{!! $sel('user','Operator / employee',$users) !!}{!! $sel('account','Account',$accounts) !!}{!! $sel('provider','Provider',$providers) !!}
  @if(in_array('status',$filters))<div><label class="lbl">Status</label><select name="status" class="input"><option value="">All</option>@foreach(['pending','processing','completed'] as $s)<option {{ request('status')==$s?'selected':'' }}>{{ $s }}</option>@endforeach</select></div>@endif
  <button class="btn">Apply</button></form>
<div class="card p-0 overflow-x-auto">
  <div class="hidden print:block p-3 font-bold">{{ \App\Models\Setting::get('business_name') }} - {{ $title }} ({{ $from }} to {{ $to }})</div>
  <table class="tbl"><tr>@foreach($d['cols'] as $c)<th class="{{ in_array($c[1],['money','num','nosum','bal'])?'text-right':'' }}">{{ $c[0] }}</th>@endforeach</tr>
  @php $tot = []; @endphp
  @forelse($d['rows'] as $row)
    <tr class="{{ in_array($row[0] ?? '', $d['bold'] ?? [], true) ? 'font-bold bg-slate-50' : '' }}">@foreach($row as $i=>$v)@php $k = $d['cols'][$i][1] ?? 'text'; if(in_array($k,['money','num'])) $tot[$i] = ($tot[$i] ?? 0) + (float)$v; @endphp
      <td class="{{ in_array($k,['money','num','nosum','bal'])?'text-right':'' }}">@if(in_array($k,['money','nosum','bal']))@if(is_numeric($v)){{ number_format((float)$v,2) }}@else{{ $v }}@endif @elseif($k==='date')@d($v)@else{{ $v }}@endif</td>@endforeach</tr>
  @empty<tr><td colspan="{{ count($d['cols']) }}" class="text-center text-slate-400 py-6">{{ $d['note'] ?? 'No data for the selected filters.' }}</td></tr>@endforelse
  @if(count($d['rows']) && $tot)<tr class="font-bold bg-slate-100">@foreach($d['cols'] as $i=>$c)<td class="{{ in_array($c[1],['money','num'])?'text-right':'' }}">@if($i===0)TOTAL @elseif(isset($tot[$i])){{ $c[1]==='money' ? number_format($tot[$i],2) : $tot[$i] }}@endif</td>@endforeach</tr>@endif
  </table></div>
@if(!empty($d['note']) && count($d['rows']))<p class="text-xs text-slate-500 mt-2">{{ $d['note'] }}</p>@endif
@endsection
