@extends('layouts.app')
@section('title', 'Event Keamanan')

@section('content')
<div class="flex items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-white">Event Keamanan</h1>
        <p class="text-sm text-slate-400 mt-0.5">Log semua kejadian keamanan: temuan ancaman, perubahan file, kegagalan scan</p>
    </div>
    <form method="POST" action="{{ route('events.read') }}">
        @csrf
        <button class="text-xs rounded-xl border border-slate-700 px-4 py-2.5 text-slate-300 hover:text-white hover:border-slate-500 transition whitespace-nowrap">Tandai dibaca</button>
    </form>
</div>

<div class="mt-5 flex gap-1.5 text-xs flex-wrap">
    <a href="{{ route('events.index') }}" class="rounded-lg px-3 py-1.5 {{ !request('severity') ? 'bg-emerald-500/20 text-emerald-400' : 'text-slate-400 hover:bg-slate-800' }}">Semua</a>
    @foreach(['critical', 'high', 'medium', 'low', 'info'] as $sev)
        <a href="{{ route('events.index', ['severity' => $sev]) }}" class="rounded-lg px-3 py-1.5 capitalize {{ request('severity') === $sev ? 'bg-emerald-500/20 text-emerald-400' : 'text-slate-400 hover:bg-slate-800' }}">{{ $sev }}</a>
    @endforeach
</div>

<div class="mt-4 rounded-2xl border border-slate-800 bg-slate-900/60 overflow-hidden">
    @if($events->count())
        <ul class="divide-y divide-slate-800/60">
            @foreach($events as $event)
                @php $sb = severity_badge($event->severity); @endphp
                <li class="flex items-start gap-3 px-4 sm:px-5 py-4 {{ $event->read_at ? 'opacity-60' : '' }}">
                    <span class="mt-1.5 w-2 h-2 rounded-full shrink-0 {{ $event->severity === 'critical' ? 'bg-red-400' : ($event->severity === 'high' ? 'bg-orange-400' : ($event->severity === 'medium' ? 'bg-amber-400' : 'bg-slate-400')) }}"></span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full border {{ $sb['class'] }} px-2 py-0.5 text-[10px] font-bold">{{ $sb['label'] }}</span>
                            <p class="font-medium text-white text-sm">{{ $event->title }}</p>
                        </div>
                        @if($event->description)<p class="mt-1 text-sm text-slate-400">{{ $event->description }}</p>@endif
                        <p class="mt-1 text-[11px] text-slate-600">
                            {{ $event->created_at->format('d M Y H:i') }} &bull; {{ $event->created_at->diffForHumans() }}
                            @if($event->scan) &bull; <a href="{{ route('scans.show', $event->scan) }}" class="text-emerald-400 hover:text-emerald-300 font-mono">{{ $event->scan->code }}</a>@endif
                        </p>
                    </div>
                </li>
            @endforeach
        </ul>
    @else
        <p class="px-5 py-10 text-center text-sm text-slate-500">Belum ada event keamanan.</p>
    @endif
</div>

<div class="mt-6">{{ $events->links() }}</div>
@endsection
