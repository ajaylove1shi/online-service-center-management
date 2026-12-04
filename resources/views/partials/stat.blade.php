@php
 $tones = ['indigo'=>'bg-indigo-50 text-indigo-600','green'=>'bg-emerald-50 text-emerald-600','red'=>'bg-rose-50 text-rose-600','amber'=>'bg-amber-50 text-amber-600','sky'=>'bg-sky-50 text-sky-600','slate'=>'bg-slate-100 text-slate-600'];
 $valTone = ['red'=>'text-rose-600','green'=>'text-emerald-600'];
@endphp
<div class="card flex items-start gap-3 transition hover:shadow-md">
  <div class="rounded-xl p-2.5 {{ $tones[$tone ?? 'indigo'] }}">@include('partials.icon',['n'=>$icon ?? 'chart','c'=>'w-5 h-5'])</div>
  <div class="min-w-0"><div class="text-xs font-medium text-slate-500">{{ $label }}</div>
    <div class="text-lg sm:text-xl font-bold text-slate-900 truncate {{ ($vt ?? null) ? ($valTone[$vt] ?? '') : '' }}">{{ $value }}</div>
    @isset($sub)<div class="text-xs text-slate-400 mt-0.5">{{ $sub }}</div>@endisset</div>
</div>
