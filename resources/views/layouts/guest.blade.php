<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0b1220">
    <title>{{ __('Masuk') }} — {{ app_branding('app_name') }}</title>

    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/png" href="{{ app_branding('app_favicon') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ app_branding('app_name') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-950 text-slate-100 antialiased selection:bg-emerald-500/30">
    {{-- Latar dekoratif --}}
    <div class="fixed inset-0 -z-10 overflow-hidden pointer-events-none">
        <div class="absolute -top-40 -left-40 w-[32rem] h-[32rem] rounded-full bg-emerald-500/10 blur-3xl"></div>
        <div class="absolute -bottom-40 -right-40 w-[32rem] h-[32rem] rounded-full bg-blue-500/10 blur-3xl"></div>
        <div class="absolute inset-0 opacity-[0.15]" style="background-image:linear-gradient(rgba(148,163,184,.08) 1px,transparent 1px),linear-gradient(90deg,rgba(148,163,184,.08) 1px,transparent 1px);background-size:44px 44px"></div>
    </div>

    <main class="min-h-full flex flex-col sm:items-center sm:justify-center px-4 py-8 sm:py-12">
        <div class="w-full max-w-md">

            {{-- Brand --}}
            <div class="flex flex-col items-center mb-8">
                <img src="{{ app_branding('app_logo') }}" alt="Logo" class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl shadow-lg shadow-emerald-500/20 object-cover">
                <h1 class="mt-4 text-xl sm:text-2xl font-bold tracking-tight text-white">{{ app_branding('app_name') }}</h1>
                <p class="mt-1 text-xs sm:text-sm text-slate-400">Malware Scanner &amp; Security Monitoring</p>
            </div>

            <div class="rounded-2xl border border-slate-800 bg-slate-900/70 backdrop-blur-xl shadow-2xl shadow-black/40 p-5 sm:p-8">
                @yield('content')
            </div>

            <p class="mt-6 text-center text-[11px] text-slate-500">
                &copy; {{ date('Y') }} {{ app_branding('app_name') }} — Detect &bull; Quarantine &bull; Review &bull; Action
            </p>
        </div>
    </main>

    @stack('scripts')
</body>
</html>
