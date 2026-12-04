<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sign in · {{ \App\Models\Setting::get('business_name','Service Center') }}</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script><script>tailwind.config={theme:{extend:{fontFamily:{sans:['Inter','sans-serif']}}}}</script></head>
<body class="min-h-screen font-sans antialiased bg-slate-50 grid lg:grid-cols-2">
<div class="hidden lg:flex flex-col justify-between bg-gradient-to-br from-indigo-600 via-indigo-700 to-slate-900 text-white p-12">
  <div class="text-lg font-semibold">{{ \App\Models\Setting::get('business_name','Service Center') }}</div>
  <div><h2 class="text-4xl font-bold leading-tight">Run your entire service center from one place.</h2>
    <p class="mt-4 text-indigo-100 max-w-md">Billing, customers, accounts, provider wallets, inventory and daily closing - organised and always in balance.</p></div>
  <div class="text-sm text-indigo-200">© {{ date('Y') }}</div>
</div>
<div class="flex items-center justify-center p-6">
<form method="POST" action="{{ route('login') }}" class="w-full max-w-sm">@csrf
  <div class="lg:hidden mb-6 text-lg font-semibold text-indigo-700">{{ \App\Models\Setting::get('business_name','Service Center') }}</div>
  <h1 class="text-2xl font-bold text-slate-900">Welcome back</h1><p class="text-sm text-slate-500 mt-1 mb-6">Sign in to continue</p>
  @if(session('err')||$errors->any())<div role="alert" class="mb-4 rounded-xl bg-rose-50 text-rose-700 ring-1 ring-rose-200 text-sm px-4 py-3">{{ session('err') ?: $errors->first() }}</div>@endif
  <label for="email" class="block text-xs font-semibold text-slate-600 mb-1.5">Email</label>
  <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="w-full min-h-[44px] rounded-xl ring-1 ring-slate-300 px-3 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 mb-4">
  <label for="password" class="block text-xs font-semibold text-slate-600 mb-1.5">Password</label>
  <input id="password" name="password" type="password" required autocomplete="current-password" class="w-full min-h-[44px] rounded-xl ring-1 ring-slate-300 px-3 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 mb-4">
  <label class="flex items-center gap-2 text-sm text-slate-600 mb-6"><input type="checkbox" name="remember" class="rounded"> Keep me signed in</label>
  <button class="w-full min-h-[44px] rounded-xl bg-indigo-600 text-white font-semibold shadow-sm transition hover:bg-indigo-700 active:scale-[.99] focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-indigo-500">Sign in</button>
</form></div></body></html>
