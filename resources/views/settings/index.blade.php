@extends('layouts.app')
@section('title','Settings')
@section('content')
@php $S = fn($k,$d='')=>\App\Models\Setting::get($k,$d); @endphp
<h1 class="mb-5">Business Settings</h1>
<div class="grid lg:grid-cols-3 gap-4">
<form method="POST" enctype="multipart/form-data" action="{{ route('settings.save') }}" class="lg:col-span-2 card grid sm:grid-cols-2 gap-3">@csrf
  <div class="sm:col-span-2"><label class="lbl">Business name</label><input name="business_name" value="{{ $S('business_name') }}" class="input" required></div>
  <div class="sm:col-span-2"><label class="lbl">Address</label><textarea name="business_address" rows="2" class="input">{{ $S('business_address') }}</textarea></div>
  <div><label class="lbl">Phone</label><input name="business_phone" value="{{ $S('business_phone') }}" class="input"></div>
  <div><label class="lbl">Email</label><input name="business_email" value="{{ $S('business_email') }}" class="input"></div>
  <div><label class="lbl">GSTIN</label><input name="business_gstin" value="{{ $S('business_gstin') }}" class="input"></div>
  <div><label class="lbl">Logo</label><input type="file" name="logo" class="input">@if($S('business_logo'))<img src="{{ asset('storage/'.$S('business_logo')) }}" class="h-10 mt-1">@endif</div>
  <div><label class="lbl">Receipt number prefix</label><input name="receipt_prefix" value="{{ $S('receipt_prefix','RCP') }}" class="input"><p class="text-xs text-slate-500">Format: PREFIX-YYMM-00001</p></div>
  <div><label class="lbl">Receipt paper</label><select name="receipt_paper" class="input">@foreach(['a4'=>'A4','a5'=>'A5','thermal'=>'Thermal 80mm'] as $k=>$l)<option value="{{ $k }}" {{ $S('receipt_paper','a5')==$k?'selected':'' }}>{{ $l }}</option>@endforeach</select></div>
  <div class="sm:col-span-2"><label class="lbl">Receipt footer</label><input name="receipt_footer" value="{{ $S('receipt_footer') }}" class="input"></div>
  <div class="sm:col-span-2"><label class="lbl">Receipt terms & conditions</label><textarea name="receipt_terms" rows="2" class="input">{{ $S('receipt_terms') }}</textarea></div>
  <label class="flex gap-2 text-sm"><input type="checkbox" name="show_portal_fee_on_receipt" value="1" {{ $S('show_portal_fee_on_receipt','1')=='1'?'checked':'' }}> Show portal fee line on receipt</label>
  <div></div>
  <label class="flex gap-2 text-sm"><input type="checkbox" name="gst_enabled" value="1" {{ $S('gst_enabled')=='1'?'checked':'' }}> Enable GST on bills</label>
  <div><label class="lbl">GST %</label><input type="number" step="0.01" name="gst_percent" value="{{ $S('gst_percent',18) }}" class="input"></div>
  <div><label class="lbl">Financial year starts in month (1-12)</label><input type="number" min="1" max="12" name="fy_start_month" value="{{ $S('fy_start_month',4) }}" class="input"></div>
  <div><label class="lbl">Currency</label><input value="INR (₹)" class="input" disabled></div>
  <div class="sm:col-span-2"><button class="btn">Save settings</button> <span class="text-xs text-slate-500 ml-2">Users & roles: Employees menu · Categories & payment accounts: their own menus.</span></div>
</form>
<div class="space-y-4">
  <div class="card space-y-2"><div class="font-semibold text-sm">Backup</div><a class="btn w-full justify-center" href="{{ route('settings.backup') }}">Create &amp; download backup now</a>
    @foreach($backups as $b)<a class="block text-xs text-indigo-600" href="{{ route('settings.download',basename($b)) }}">{{ basename($b) }}</a>@endforeach</div>
  <form method="POST" enctype="multipart/form-data" action="{{ route('settings.restore') }}" class="card space-y-2" onsubmit="return confirm('This REPLACES all current data with the backup. Continue?')">@csrf
    <div class="font-semibold text-sm text-red-700">Restore backup</div><input type="file" name="file" class="input" required>
    <label class="flex gap-2 text-xs"><input type="checkbox" name="confirm" value="1" required> I understand current data will be replaced (a safety backup is taken first)</label><button class="btn-red w-full justify-center">Restore</button></form>
</div></div>
@endsection
