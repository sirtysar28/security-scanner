@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')

{{-- ===== Hero stats ===== --}}
<div class="grid grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">

    @php
        $cards = [
            ['safe', 'Aman', 'emerald', 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['low', 'Risiko Rendah', 'sky', 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['medium', 'Risiko Sedang', 'amber', 'M12 9v2m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z'],
            ['high', 'Risiko Tinggi', 'orange', 'M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z'],
            ['critical', 'Kritis', 'red', 'M12 8v5m0 4h.01M4.9 4.9A9 9 0 0012 21a9 9 0 007.1-16.1M12 3v3'],
        ];
    @endphp
    @foreach($cards as [$key, $label, $color, $path])
        @php $b = risk_badge($key === 'safe' && $riskCounts['safe'] > 0 ? 'safe' : $key); @endphp
        <div class="rounded-2xl border border-{{ $color }}-500/20 bg-{{ $color }}-500/[0.06] p-4">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full {{ $b['dot'] }} animate-pulse"></span>
                <span class="text-[11px] font-semibold uppercase tracking-wider text-{{ $color }}-400">{{ $label }}</span>
            </div>
            <p class="mt-2 text-3xl font-black text-white tabular-nums">{{ $riskCounts[$key] }}</p>
            <p class="text-[11px] text-slate-500 mt-0.5">website</p>
        </div>
    @endforeach
</div>

{{-- ===== Baris ringkasan ===== --}}
<div class="mt-4 grid grid-cols-1 xl:grid-cols-3 gap-4">

    {{-- Skor keamanan rata-rata --}}
    <div class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-semibold text-white">Postur Keamanan</h3>
            @php $avg = $websites->where('score', '!=', null)->avg('score'); @endphp
            @if($avg !== null)
                @php $lvl = \App\Models\Scan::riskLevelFromScore((int) round($avg)); $b = risk_badge($lvl); @endphp
                <span class="inline-flex items-center gap-1.5 rounded-full border {{ $b['class'] }} px-2.5 py-0.5 text-[10px] font-bold">
                    <span class="w-1.5 h-1.5 rounded-full {{ $b['dot'] }}"></span>{{ $b['label'] }}
                </span>
            @endif
        </div>

        {{-- Gauge --}}
        <div class="mt-4 flex items-end gap-4">
            <div class="relative w-24 h-24 shrink-0">
                <svg viewBox="0 0 36 36" class="w-24 h-24 -rotate-90">
                    <circle cx="18" cy="18" r="15.9" fill="none" stroke="currentColor" class="text-slate-800" stroke-width="3.4"/>
                    @php
                        $score = $avg ?? 0;
                        $gaugeColor = $score <= 20 ? 'text-emerald-400' : ($score <= 40 ? 'text-sky-400' : ($score <= 60 ? 'text-amber-400' : ($score <= 80 ? 'text-orange-400' : 'text-red-400')));
                    @endphp
                    <circle cx="18" cy="18" r="15.9" fill="none" stroke="currentColor" class="{{ $gaugeColor }}" stroke-width="3.4"
                        stroke-dasharray="{{ min(100, $score) }} 100" stroke-linecap="round"/>
                </svg>
                <div class="absolute inset-0 grid place-items-center rotate-0">
                    <div class="text-center">
                        <p class="text-2xl font-black text-white leading-none">{{ (int) $score }}<span class="text-xs text-slate-500 font-semibold">/100</span></p>
                    </div>
                </div>
            </div>
            <div class="min-w-0 text-sm space-y-1.5 text-slate-400">
                <p class="flex justify-between gap-4"><span>Total website</span><b class="text-white">{{ $websites->count() }}</b></p>
                <p class="flex justify-between gap-4"><span>Ancaman terbuka</span><b class="text-red-400">{{ $openThreats }}</b></p>
                <p class="flex justify-between gap-4"><span>File berubah/baru</span><b class="text-orange-400">{{ $integrityIssues }}</b></p>
            </div>
        </div>

        {{-- Sparkline 10 scan terakhir --}}
        @if($scoreHistory->count())
            <div class="mt-4">
                <p class="text-[11px] text-slate-500 mb-1.5">Tren skor — {{ $scoreHistory->count() }} scan terakhir</p>
                <div class="flex items-end gap-1 h-12">
                    @foreach($scoreHistory as $s)
                        @php $h = max(8, 100 - $s->score); $c = $s->score <= 20 ? 'bg-emerald-400' : ($s->score <= 40 ? 'bg-sky-400' : ($s->score <= 60 ? 'bg-amber-400' : ($s->score <= 80 ? 'bg-orange-400' : 'bg-red-400'))); @endphp
                        <a href="{{ route('scans.show', $s) }}" title="{{ $s->code }} — {{ $s->score }}/100"
                           class="flex-1 {{ $c }} hover:opacity-70 rounded-sm transition-opacity" style="height: {{ $h }}%"></a>
                    @endforeach
                </div>
            </div>
        @endif

        <a href="{{ route('websites.create') }}" class="mt-5 flex items-center justify-center gap-2 rounded-xl bg-emerald-500 px-4 py-2.5 text-sm font-bold text-slate-950 hover:bg-emerald-400 transition w-full">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Scan Baru
        </a>
    </div>

    {{-- Scan terakhir --}}
    <div class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-semibold text-white">Scan Terakhir</h3>
            @if($lastScan)
                <span class="text-[11px] text-slate-500">{{ $lastScan->completed_at?->diffForHumans() }}</span>
            @endif
        </div>
        @if($lastScan)
            @php $b = risk_badge($lastScan->risk_level); @endphp
            <div class="mt-3 space-y-3">
                <a href="{{ route('scans.show', $lastScan) }}" class="block rounded-xl border border-slate-800 bg-slate-800/40 p-4 hover:border-emerald-500/40 transition group">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-white truncate group-hover:text-emerald-400">{{ $lastScan->website?->domain }}</p>
                            <p class="text-xs text-slate-500 font-mono">{{ $lastScan->code }} &bull; {{ $lastScan->completed_at?->format('d M Y H:i') }}</p>
                        </div>
                        <span class="text-2xl font-black {{ $score <= 40 ? 'text-emerald-400' : 'text-orange-400' }}">{{ $lastScan->score }}</span>
                    </div>
                </a>
                <div class="grid grid-cols-2 gap-3 text-center">
                    <div class="rounded-xl bg-slate-800/40 p-3">
                        <p class="text-xl font-bold text-white tabular-nums">{{ $lastScan->files_scanned }}</p>
                        <p class="text-[11px] text-slate-500">file discan</p>
                    </div>
                    <div class="rounded-xl bg-slate-800/40 p-3">
                        <p class="text-xl font-bold {{ $lastScan->threats_found > 0 ? 'text-red-400' : 'text-emerald-400' }} tabular-nums">{{ $lastScan->threats_found }}</p>
                        <p class="text-[11px] text-slate-500">ancaman</p>
                    </div>
                </div>
            </div>
        @else
            <div class="mt-6 text-center">
                <p class="text-4xl mb-2">🛡️</p>
                <p class="text-sm text-slate-400">Belum ada scan. Tambahkan website lalu jalankan scan pertama untuk membuat baseline keamanan.</p>
            </div>
        @endif
    </div>

    {{-- Event terbaru --}}
    <div class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-semibold text-white">Event Keamanan Terbaru</h3>
            <a href="{{ route('events.index') }}" class="text-xs text-emerald-400 hover:text-emerald-300">Semua &rarr;</a>
        </div>
        <div class="mt-3 space-y-2">
            @forelse($recentEvents as $event)
                @php $b = severity_badge($event->severity); @endphp
                <div class="flex items-start gap-3 rounded-xl bg-slate-800/40 p-3">
                    <span class="mt-1 w-2 h-2 rounded-full shrink-0 {{ $b === severity_badge('critical') ? 'bg-red-400' : ($b === severity_badge('high') ? 'bg-orange-400' : ($b === severity_badge('medium') ? 'bg-amber-400' : 'bg-slate-400')) }}"></span>
                    <div class="min-w-0">
                        <p class="text-sm text-white leading-snug">{{ $event->title }}</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">{{ $event->created_at->diffForHumans() }}</p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500 py-6 text-center">Belum ada event.</p>
            @endforelse
        </div>
    </div>
</div>

{{-- ===== Recent scans + websites ===== --}}
<div class="mt-4 grid grid-cols-1 xl:grid-cols-2 gap-4">

    {{-- Recent scan --}}
    <div class="rounded-2xl border border-slate-800 bg-slate-900/60 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-800">
            <h3 class="text-sm font-semibold text-white">Scan Terbaru</h3>
            <a href="{{ route('scans.index') }}" class="text-xs text-emerald-400 hover:text-emerald-300">Riwayat lengkap &rarr;</a>
        </div>
        @if($recentScans->count())
            <ul class="divide-y divide-slate-800/70">
                @foreach($recentScans->take(6) as $scan)
                    @php $b = risk_badge($scan->risk_level); @endphp
                    <li>
                        <a href="{{ route('scans.show', $scan) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-slate-800/40 transition">
                            <span class="w-2.5 h-2.5 rounded-full {{ $b['dot'] }} shrink-0"></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-white truncate">{{ $scan->website?->domain ?? '-' }}</p>
                                <p class="text-[11px] text-slate-500">{{ $scan->code }} &bull; {{ $scan->files_scanned }} file</p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-sm font-bold {{ $scan->threats_found > 0 ? 'text-red-400' : 'text-emerald-400' }}">{{ $scan->threats_found }} ancaman</p>
                                <p class="text-[11px] text-slate-500">{{ $scan->completed_at?->format('H:i') ?: $scan->status }}</p>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="px-5 py-8 text-sm text-slate-500 text-center">Belum ada riwayat scan.</p>
        @endif
    </div>

    {{-- Websites --}}
    <div class="rounded-2xl border border-slate-800 bg-slate-900/60 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-800">
            <h3 class="text-sm font-semibold text-white">Website Terpantau</h3>
            <a href="{{ route('websites.index') }}" class="text-xs text-emerald-400 hover:text-emerald-300">Kelola &rarr;</a>
        </div>
        @if($websites->count())
            <ul class="divide-y divide-slate-800/70">
                @foreach($websites->take(6) as $website)
                    @php $b = risk_badge($website->risk_level); @endphp
                    <li>
                        <div class="flex items-center gap-3 px-5 py-3">
                            <span class="w-2.5 h-2.5 rounded-full {{ $b['dot'] }} shrink-0"></span>
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('websites.show', $website) }}" class="text-sm font-medium text-white hover:text-emerald-400 truncate block">{{ $website->domain }}</a>
                                <p class="text-[11px] text-slate-500">Scan terakhir: {{ $website->last_scan_at?->diffForHumans() ?? 'belum pernah' }}</p>
                            </div>
                            <form method="POST" action="{{ route('websites.scan', [$website, 'full']) }}">
                                @csrf
                                <button type="submit" class="text-xs rounded-lg border border-slate-700 px-2.5 py-1.5 text-slate-300 hover:border-emerald-500/50 hover:text-emerald-400 transition">Scan</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="px-5 py-8 text-sm text-slate-500 text-center">Belum ada website terpantau.</p>
        @endif
    </div>
</div>

@endsection
