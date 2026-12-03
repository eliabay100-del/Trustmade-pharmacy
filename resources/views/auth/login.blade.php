@php
    // PART D — branding from settings (nothing hard-coded; falls back to config default).
    $brandName = \App\Models\Setting::value('business_name', config('pmas.default_business_name'));
    $brandPrimary = \App\Models\Setting::value('brand_primary_color', config('pmas.default_brand_primary_color'));
    $brandAccent = \App\Models\Setting::value('brand_accent_color', config('pmas.default_brand_accent_color'));
    $brandLogo = \App\Models\Setting::logoPath();
@endphp
<!doctype html>
<html lang="en" style="@include('partials.brand-vars')">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="{{ $brandPrimary }}">
    <meta name="robots" content="noindex, nofollow">
    @include('partials.head-icons')
    <title>Sign in | {{ $brandName }}</title>
    <meta name="description" content="Sign in to {{ $brandName }} — pharmacy operations for medicines, retail products, stock and sales.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .login-fade { animation: login-rise .5s ease both; }
        @keyframes login-rise { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .login-glow { background: radial-gradient(circle at 18% 12%, rgba(31,174,134,.28), transparent 42%), radial-gradient(circle at 88% 92%, rgba(111,231,189,.14), transparent 46%); }
        .login-grid { background-image: linear-gradient(rgba(255,255,255,.045) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.045) 1px, transparent 1px); background-size: 34px 34px; }
        @media (prefers-reduced-motion: reduce) { .login-fade { animation: none; } }
    </style>
</head>
<body class="min-h-screen bg-[#F4F6F5] text-[#16231F]">
    <div id="offline-banner" class="hidden fixed top-0 inset-x-0 z-[9999] bg-red-600 text-white text-center text-sm py-2">You are offline. Sales and other actions cannot be saved until you reconnect.</div>
    <script>(function(){var b=document.getElementById('offline-banner');if(!b)return;function u(){b.classList.toggle('hidden',navigator.onLine);}u();window.addEventListener('online',u);window.addEventListener('offline',u);})();</script>
<script>(function(){if(!('serviceWorker' in navigator))return;if(location.protocol!=='https:'&&location.hostname!=='localhost'&&location.hostname!=='127.0.0.1')return;window.addEventListener('load',function(){navigator.serviceWorker.register('/sw.js').catch(function(){});});})();</script>
    <div class="flex min-h-screen flex-col items-center justify-center px-5 py-10">
        <main class="login-fade grid w-full max-w-4xl overflow-hidden rounded-2xl border border-[#DDE5E1] bg-white shadow-[0_24px_60px_rgba(16,40,34,.10)] lg:grid-cols-2">

            {{-- Brand panel --}}
            <section class="login-glow relative hidden flex-col justify-between overflow-hidden p-11 text-white lg:flex" style="background-color: var(--brand-accent);">
                <div class="login-grid absolute inset-0 opacity-60"></div>
                <div class="relative">
                    <div class="flex items-center gap-3">
                        @if($brandLogo)
                            <img src="{{ Storage::url($brandLogo) }}" alt="{{ $brandName }} logo" class="h-10 w-10 rounded-xl bg-white p-1 object-contain">
                        @else
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl text-sm font-bold text-white" style="background-color: var(--brand-primary);">{{ mb_strtoupper(mb_substr($brandName, 0, 1)) }}</span>
                        @endif
                        <span class="flex flex-col leading-tight">
                            <span class="text-lg font-bold tracking-tight">{{ $brandName }}</span>
                            <span class="text-[11px] font-medium uppercase tracking-[.18em] text-[#7A8F85]">by {{ config('pmas.vendor_name') }}</span>
                        </span>
                    </div>

                    <p class="mt-20 text-[11px] font-semibold uppercase tracking-[.22em] text-[#6FE7BD]">Pharmacy operations</p>
                    <p class="mt-3 max-w-xs text-[2rem] font-bold leading-[1.15] tracking-tight">Every sale, every batch, every birr — one record.</p>

                    <ul class="mt-9 space-y-3.5 text-sm text-[#CFE0D9]">
                        <li class="flex items-start gap-3"><span class="mt-1.5 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-[#1FAE86]"></span>Stock counted per branch, per batch, with expiry on every line.</li>
                        <li class="flex items-start gap-3"><span class="mt-1.5 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-[#1FAE86]"></span>The drawer counted at both ends of every shift.</li>
                        <li class="flex items-start gap-3"><span class="mt-1.5 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-[#1FAE86]"></span>Books and reports written by the same sale.</li>
                    </ul>
                </div>

                <div class="relative mt-12 flex items-center gap-2 text-xs text-[#7A8F85]">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#1FAE86]"></span>
                    Works offline · multi-branch · double-entry books
                </div>
            </section>

            {{-- Sign-in form --}}
            <section class="p-7 sm:p-11">
                <div class="mb-9 flex items-center gap-3 lg:hidden">
                    @if($brandLogo)
                        <img src="{{ Storage::url($brandLogo) }}" alt="{{ $brandName }} logo" class="h-10 w-10 rounded-xl border border-[#DDE5E1] bg-white p-1 object-contain">
                    @else
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl text-sm font-bold text-white" style="background-color: var(--brand-primary);">{{ mb_strtoupper(mb_substr($brandName, 0, 1)) }}</span>
                    @endif
                    <span class="flex flex-col leading-tight">
                        <span class="text-lg font-bold tracking-tight">{{ $brandName }}</span>
                        <span class="text-[11px] font-medium uppercase tracking-[.18em] text-[#6D7D77]">by {{ config('pmas.vendor_name') }}</span>
                    </span>
                </div>

                <div class="mb-8">
                    <p class="text-[11px] font-semibold uppercase tracking-[.22em]" style="color: var(--brand-primary);">Welcome back</p>
                    <h1 class="mt-2 text-[1.7rem] font-bold leading-tight tracking-tight text-[#16231F]">Sign in to {{ $brandName }}</h1>
                    <p class="mt-2 text-sm leading-6 text-[#6D7D77]">Use your staff account to continue.</p>
                </div>

                @if($errors->any())
                    <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
                @endif

                <form action="{{ route('login.submit') }}" method="POST" class="space-y-5">
                    @csrf
                    <div>
                        <label for="username" class="mb-2 block text-[13px] font-semibold text-[#16231F]">Username</label>
                        <input id="username" type="text" name="username" value="{{ old('username') }}" autocomplete="username" placeholder="Your username"
                               class="w-full rounded-xl border border-[#DDE5E1] bg-white px-4 py-3 text-sm text-[#16231F] placeholder:text-[#9FB0A8] focus:border-[var(--brand-primary)] focus:outline-none focus:ring-4 focus:ring-[var(--brand-primary)]/10" required autofocus>
                    </div>
                    <div>
                        <div class="mb-2 flex items-center justify-between">
                            <label for="password" class="block text-[13px] font-semibold text-[#16231F]">Password</label>
                            <span class="text-[11px] font-medium uppercase tracking-wider text-[#9FB0A8]">Staff access</span>
                        </div>
                        <input id="password" type="password" name="password" autocomplete="current-password" placeholder="Enter your password"
                               class="w-full rounded-xl border border-[#DDE5E1] bg-white px-4 py-3 text-sm text-[#16231F] placeholder:text-[#9FB0A8] focus:border-[var(--brand-primary)] focus:outline-none focus:ring-4 focus:ring-[var(--brand-primary)]/10" required>
                    </div>
                    <button type="submit"
                            class="flex w-full items-center justify-center gap-2 rounded-xl px-5 py-[.85rem] text-sm font-semibold text-white shadow-sm transition hover:brightness-95 active:scale-[.995]"
                            style="background-color: var(--brand-primary);">
                        Sign in
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5-5 5M6 12h12"/></svg>
                    </button>
                </form>

                <p class="mt-8 border-t border-[#EDF2EF] pt-5 text-center text-xs leading-5 text-[#9FB0A8]">{{ $brandName }} is for authorised staff only. Never share your sign-in details.</p>
            </section>
        </main>

        <p class="mt-6 text-center text-xs text-[#6D7D77]">
            Powered by <a href="{{ config('pmas.vendor_url') }}" target="_blank" rel="noopener" class="font-semibold hover:underline" style="color: var(--brand-primary);">{{ config('pmas.vendor_name') }}</a>
        </p>
    </div>
</body>
</html>
