<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ \App\Models\Setting::get('pwa_theme_color', '#0b1220') }}">
    <title>@yield('title', 'Dashboard') — {{ app_branding('app_name') }}</title>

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

    <div class="flex min-h-screen">

        {{-- ===== Sidebar (desktop) ===== --}}
        <aside id="sidebar" class="fixed lg:sticky top-0 left-0 z-50 h-screen w-72 -translate-x-full lg:translate-x-0 transition-transform duration-200 bg-slate-900/95 backdrop-blur-xl border-r border-slate-800 flex flex-col">
            <div class="flex items-center gap-3 px-5 h-16 border-b border-slate-800 shrink-0">
                <img src="{{ app_branding('app_logo') }}" alt="Logo" class="w-9 h-9 rounded-xl object-cover">
                <div class="min-w-0">
                    <p class="text-sm font-bold text-white truncate">{{ app_branding('app_name') }}</p>
                    <p class="text-[10px] text-emerald-400 font-mono">SECURITY CENTER</p>
                </div>
                <button type="button" data-sidebar-close class="ml-auto lg:hidden p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
                @include('partials.nav-items')
            </nav>

            <div class="p-3 border-t border-slate-800 shrink-0">
                <div class="flex items-center gap-3 rounded-xl bg-slate-800/60 px-3 py-2.5">
                    <div class="w-9 h-9 rounded-full bg-emerald-500/20 border border-emerald-500/40 grid place-items-center text-emerald-400 font-bold text-sm">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-white truncate">{{ auth()->user()->name }}</p>
                        <p class="text-[11px] text-slate-400 truncate">{{ auth()->user()->email }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" title="Keluar" class="p-2 rounded-lg text-slate-400 hover:text-red-400 hover:bg-red-500/10">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Overlay mobile --}}
        <div id="sidebar-overlay" class="fixed inset-0 z-40 hidden bg-black/60 backdrop-blur-sm lg:hidden"></div>

        {{-- ===== Konten ===== --}}
        <div class="flex-1 min-w-0 flex flex-col">

            {{-- Topbar --}}
            <header class="sticky top-0 z-30 h-16 bg-slate-950/80 backdrop-blur-xl border-b border-slate-800 flex items-center gap-3 px-4 sm:px-6">
                <button type="button" data-sidebar-open class="lg:hidden p-2 -ml-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <h2 class="font-semibold text-white truncate">@yield('title', 'Dashboard')</h2>
                <div class="ml-auto flex items-center gap-2">
                    <a href="{{ route('events.index') }}" class="relative p-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800" title="Event Keamanan">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.7V5a2 2 0 10-4 0v.3A6 6 0 006 11v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        @php $unread = \App\Models\SecurityEvent::whereNull('read_at')->count(); @endphp
                        @if($unread > 0)
                            <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-red-500 text-white text-[10px] font-bold grid place-items-center">{{ $unread > 99 ? '99+' : $unread }}</span>
                        @endif
                    </a>
                    <a href="{{ route('quarantine.index') }}" class="relative p-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800" title="Karantina File">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
                        @php $quarantinedCount = \App\Models\QuarantinedFile::where('status', 'quarantined')->when(! auth()->user()->isAdmin(), fn ($q) => $q->whereHas('website', fn ($w) => $w->where(fn ($ww) => $ww->where('user_id', auth()->id())->orWhereNull('user_id'))))->count(); @endphp
                        @if($quarantinedCount > 0)
                            <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-purple-500 text-white text-[10px] font-bold grid place-items-center">{{ $quarantinedCount > 99 ? '99+' : $quarantinedCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('websites.create') }}" class="hidden sm:inline-flex items-center gap-2 rounded-lg bg-emerald-500 px-3 py-2 text-sm font-semibold text-slate-950 hover:bg-emerald-400 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        Scan Baru
                    </a>
                </div>
            </header>

            <main class="flex-1 px-4 sm:px-6 py-6 pb-24 lg:pb-8 w-full max-w-7xl mx-auto">
                @include('partials.flash')
                @yield('content')
            </main>

            <footer class="hidden lg:block px-6 py-4 border-t border-slate-800 text-xs text-slate-500">
                {{ app_branding('app_name') }} &bull; Queue: <span class="font-mono">{{ config('queue.default') }}</span> &bull; ClamAV: <span class="font-mono">{{ app(\App\Services\Scanner\ClamAvService::class)->available() ? 'aktif' : 'tidak ada' }}</span> &bull; YARA: <span class="font-mono">{{ app(\App\Services\Scanner\YaraService::class)->available() ? 'aktif' : 'tidak ada' }}</span>
            </footer>
        </div>
    </div>

    {{-- ===== Bottom nav (mobile / PWA) ===== --}}
    <nav class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-slate-900/95 backdrop-blur-xl border-t border-slate-800 pb-[env(safe-area-inset-bottom)]">
        <div class="grid grid-cols-6 text-[11px]">
            @php
                $nav = [
                    ['dashboard', route('dashboard'), 'Home', 'M3 12l9-9 9 9M5 10v10a1 1 0 001 1h3m10-11v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
                    ['websites', route('websites.index'), 'Website', '21 12a9 9 0 11-18 0 9 9 0 0118 0zM3.6 9h16.8M3.6 15h16.8M12 3a15 15 0 010 18 15 15 0 010-18z'],
                    ['scans.index', route('scans.index'), 'Scan', '4 7v10c0 1.7 3.6 3 8 3s8-1.3 8-3V7M4 7c0 1.7 3.6 3 8 3s8-1.3 8-3M4 7c0-1.7 3.6-3 8-3s8 1.3 8 3'],
                    ['quarantine.index', route('quarantine.index'), 'Karantina', 'M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z'],
                    ['events.index', route('events.index'), 'Event', '15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.7V5a2 2 0 10-4 0v.3A6 6 0 006 11v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9'],
                    ['settings.index', route('settings.index'), 'Setelan', '10.3 4.3a1 1 0 01.9-.3h1.6a1 1 0 01.9.3l.3 1.2a1 1 0 00.7.7l1.2.3a1 1 0 01.7.7l.3 1.2a1 1 0 01-.3.9l-.9.9a1 1 0 000 .7l.9.9a1 1 0 01.3.9l-.3 1.2a1 1 0 01-.7.7l-1.2.3a1 1 0 00-.7.7l-.3 1.2a1 1 0 01-.9.3h-1.6a1 1 0 01-.9-.3l-.3-1.2a1 1 0 00-.7-.7l-1.2-.3a1 1 0 01-.7-.7l-.3-1.2a1 1 0 01.3-.9l.9-.9a1 1 0 000-.7l-.9-.9a1 1 0 01-.3-.9l.3-1.2a1 1 0 01.7-.7l1.2-.3a1 1 0 00.7-.7l.3-1.2zM15 12a3 3 0 11-6 0 3 3 0 016 0z'],
                ];
            @endphp
            @foreach($nav as $item)
                @php $active = ($item[0] === 'dashboard' && request()->routeIs('dashboard')) || ($item[0] !== 'dashboard' && request()->routeIs($item[0].'*')); @endphp
                <a href="{{ $item[1] }}" class="flex flex-col items-center gap-1 py-2.5 {{ $active ? 'text-emerald-400' : 'text-slate-400' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $item[3] }}"/></svg>
                    <span>{{ $item[2] }}</span>
                </a>
            @endforeach
        </div>
    </nav>

    @stack('scripts')
</body>
</html>
