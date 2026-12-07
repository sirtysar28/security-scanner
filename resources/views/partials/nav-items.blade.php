@php
    $navItems = [
        [route('dashboard'), 'Dashboard', 'M3 12l9-9 9 9M5 10v10a1 1 0 001 1h3m10-11v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', request()->routeIs('dashboard')],
        [route('websites.index'), 'Website', 'M21 12a9 9 0 11-18 0 9 9 0 0118 0zM3.6 9h16.8M3.6 15h16.8M12 3a15 15 0 010 18 15 15 0 010-18z', request()->routeIs('websites.*')],
        [route('scans.index'), 'Riwayat Scan', 'M4 7v10c0 1.7 3.6 3 8 3s8-1.3 8-3V7M4 7c0 1.7 3.6 3 8 3s8-1.3 8-3M4 7c0-1.7 3.6-3 8-3s8 1.3 8 3', request()->routeIs('scans.*')],
        [route('quarantine.index'), 'Karantina', 'M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z', request()->routeIs('quarantine.*')],
        [route('rules.index'), 'Rule Deteksi', 'M9 12l2 2 4-4m5.6-3.6A9 9 0 1112 3a9 9 0 018.6 5.4z', request()->routeIs('rules.*'), auth()->user()->isAdmin()],
        [route('events.index'), 'Event Keamanan', 'M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.7V5a2 2 0 10-4 0v.3A6 6 0 006 11v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9', request()->routeIs('events.*')],
        [route('settings.index'), 'Pengaturan', 'M10.3 4.3a1 1 0 01.9-.3h1.6a1 1 0 01.9.3l.3 1.2a1 1 0 00.7.7l1.2.3a1 1 0 01.7.7l.3 1.2a1 1 0 01-.3.9l-.9.9a1 1 0 000 .7l.9.9a1 1 0 01.3.9l-.3 1.2a1 1 0 01-.7.7l-1.2.3a1 1 0 00-.7.7l-.3 1.2a1 1 0 01-.9.3h-1.6a1 1 0 01-.9-.3l-.3-1.2a1 1 0 00-.7-.7l-1.2-.3a1 1 0 01-.7-.7l-.3-1.2a1 1 0 01.3-.9l.9-.9a1 1 0 000-.7l-.9-.9a1 1 0 01-.3-.9l.3-1.2a1 1 0 01.7-.7l1.2-.3a1 1 0 00.7-.7l.3-1.2zM15 12a3 3 0 11-6 0 3 3 0 016 0z', request()->routeIs('settings.*')],
    ];
@endphp
@foreach($navItems as $item)
    @if(($item[4] ?? true))
        <a href="{{ $item[0] }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition
            {{ $item[3] ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30' : 'text-slate-400 border border-transparent hover:text-white hover:bg-slate-800/70' }}">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $item[2] }}"/></svg>
            {{ $item[1] }}
            @if($item[1] === 'Event Keamanan')
                @php $unreadNav = \App\Models\SecurityEvent::whereNull('read_at')->count(); @endphp
                @if($unreadNav > 0)
                    <span class="ml-auto min-w-[20px] h-5 px-1.5 rounded-full bg-red-500 text-white text-[10px] font-bold grid place-items-center">{{ $unreadNav > 99 ? '99+' : $unreadNav }}</span>
                @endif
            @elseif($item[1] === 'Karantina')
                @php
                    $quarantineNav = \App\Models\QuarantinedFile::where('status', 'quarantined')
                        ->when(! auth()->user()->isAdmin(), fn ($q) => $q->whereHas('website', fn ($w) => $w->where(fn ($ww) => $ww->where('user_id', auth()->id())->orWhereNull('user_id'))))
                        ->count();
                @endphp
                @if($quarantineNav > 0)
                    <span class="ml-auto min-w-[20px] h-5 px-1.5 rounded-full bg-purple-500 text-white text-[10px] font-bold grid place-items-center">{{ $quarantineNav > 99 ? '99+' : $quarantineNav }}</span>
                @endif
            @endif
        </a>
    @endif
@endforeach
