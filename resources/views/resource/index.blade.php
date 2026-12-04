@extends('layouts.app')
@section('title', $c['title'])
@section('content')
@php $ro = $c['readonly'] ?? false; $soft = in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($c['model'])); $hasActive = in_array($res, ['customers','services','products','providers','accounts']); @endphp
<div class="flex flex-wrap items-center gap-3 mb-5">
  <div class="mr-auto"><h1>{{ $c['title'] }}</h1><p class="text-sm text-slate-500">{{ $rows->total() }} record{{ $rows->total()==1?'':'s' }}</p></div>
  @if($soft)<a href="{{ route('res.trash',$res) }}" class="btn-sec">Trash</a>@endif
  @if(!$ro)<a href="{{ route('res.create',$res) }}" class="btn">@include('partials.icon',['n'=>'plus','c'=>'w-4 h-4']) Add {{ $c['single'] }}</a>@endif
</div>
<form class="noprint card !p-3 mb-4 flex flex-wrap gap-2">
  <div class="relative flex-1 min-w-[12rem]"><span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">@include('partials.icon',['n'=>'search','c'=>'w-4 h-4'])</span><input name="q" value="{{ request('q') }}" aria-label="Search" placeholder="Search…" class="input !pl-9"></div>
  @if($hasActive)<select name="active" aria-label="Status filter" class="input !w-auto"><option value="">All</option><option value="1" {{ request('active')==='1'?'selected':'' }}>Active</option><option value="0" {{ request('active')==='0'?'selected':'' }}>Inactive</option></select>@endif
  <button class="btn-sec">Filter</button>@if(request()->hasAny(['q','active']))<a href="{{ route('res.index',$res) }}" class="btn-sec">Clear</a>@endif
</form>
<form method="POST" action="{{ route('res.bulk',$res) }}" class="card !p-0 overflow-hidden" x-data="{n:0, upd(){this.n=document.querySelectorAll('.rowchk:checked').length}}">@csrf
  @if(!$ro)<div x-show="n>0" x-cloak x-transition class="noprint px-4 py-2.5 flex flex-wrap gap-2 items-center bg-indigo-50 border-b border-indigo-100"><span class="text-sm font-medium text-indigo-800" x-text="n+' selected'"></span>
    <select name="action" aria-label="Bulk action" class="input !w-auto !min-h-[34px]"><option value="activate">Activate</option><option value="deactivate">Deactivate</option><option value="delete">Delete</option></select><button class="btn btn-sm" onclick="return confirm('Apply to the selected records?')">Apply</button></div>@endif
  <div class="overflow-x-auto"><table class="tbl tbl-stack"><thead><tr>
    @if(!$ro)<th class="w-10"><input type="checkbox" aria-label="Select all" @change="document.querySelectorAll('.rowchk').forEach(c=>c.checked=$event.target.checked);upd()" class="rounded"></th>@endif
    @foreach($c['columns'] as $col)<th>@if(!str_contains($col[1],'.'))<a href="{{ request()->fullUrlWithQuery(['sort'=>$col[1],'dir'=>($sort==$col[1]&&$dir=='asc')?'desc':'asc']) }}" class="hover:text-slate-800">{{ $col[0] }}{{ $sort==$col[1]?($dir=='asc'?' ↑':' ↓'):'' }}</a>@else{{ $col[0] }}@endif</th>@endforeach
    <th class="noprint"><span class="sr-only">Actions</span></th></tr></thead>
  <tbody>
  @forelse($rows as $row)
    <tr>
      @if(!$ro)<td data-label=""><input type="checkbox" class="rowchk rounded" name="ids[]" value="{{ $row->id }}" aria-label="Select row" @change="upd()"></td>@endif
      @foreach($c['columns'] as $i => $col)
        @php $v = data_get($row, $col[1]); $f = $col[2] ?? 'text'; @endphp
        <td data-label="{{ $col[0] }}">
          @if($f==='money')<span class="font-medium">@inr($v)</span>@elseif($f==='bool'){!! $v ? '<span class="badge !bg-emerald-50 !text-emerald-700">Active</span>' : '<span class="badge">Inactive</span>' !!}@elseif($f==='date')@d($v)@elseif($f==='badge')<span class="badge">{{ $v }}</span>@elseif($f==='qty'){{ rtrim(rtrim(number_format((float)$v,2),'0'),'.') }}@else
            @if($i===0 && !empty($c['show']))<a class="link" href="{{ route($c['show'], $row->id) }}">{{ $v }}</a>@else{{ \Illuminate\Support\Str::limit((string)$v, 70) }}@endif
          @endif
        </td>
      @endforeach
      <td data-label="" class="noprint text-right"><div class="flex flex-wrap justify-end gap-1.5">
        @foreach($c['row_links'] ?? [] as [$lbl,$rt,$prm])<a class="btn-sec btn-sm" href="{{ route($rt, collect($prm)->map(fn($x)=>$x==='{id}'?$row->id:$x)->all()) }}">{{ $lbl }}</a>@endforeach
        @if(!empty($c['show']))<a class="btn-sec btn-sm" href="{{ route($c['show'],$row->id) }}">Open</a>@endif
        @if(!$ro)<a class="btn-sec btn-sm" href="{{ route('res.edit',[$res,$row->id]) }}">Edit</a>
        <button form="del{{ $row->id }}" class="btn-red btn-sm" onclick="return confirm('Delete this record?')" aria-label="Delete">Delete</button>@endif</div></td>
    </tr>
  @empty<tr><td colspan="20" class="text-center text-slate-400 py-12">No records found.@if(!$ro) <a class="link" href="{{ route('res.create',$res) }}">Add the first one</a>@endif</td></tr>@endforelse
  </tbody></table></div>
</form>
@foreach($rows as $row)@if(!$ro)<form id="del{{ $row->id }}" method="POST" action="{{ route('res.destroy',[$res,$row->id]) }}">@csrf @method('DELETE')</form>@endif @endforeach
<div class="mt-4">{{ $rows->links() }}</div>
@endsection
