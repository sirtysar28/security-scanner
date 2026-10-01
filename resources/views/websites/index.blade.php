@extends('layouts.app')
@section('title', 'Website Terpantau')

@section('content')
<div class="flex items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-white">Website Terpantau</h1>
        <p class="text-sm text-slate-400 mt-0.5">{{ $websites->total() }} website dalam pemantauan</p>
    </div>
    <a href="{{ route('websites.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-emerald-500 px-4 py-2.5 text-sm font-bold text-slate-950 hover:bg-emerald-400 transition shrink-0">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        <span class="hidden sm:inline">Tambah</span> Website
    </a>
</div>

<div class="mt-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
    @forelse($websites as $website)
        @php $b = risk_badge($website->risk_level); @endphp
        <div class="rounded-2xl border border-slate-800 bg-slate-900/60 overflow-hidden hover:border-slate-700 transition">
            <div class="p-5">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-bold text-white truncate">{{ $website->name }}</p>
                        <a href="{{ $website->url ?? 'https://'.$website->domain }}" target="_blank" rel="noopener"
                           class="text-xs text-emerald-400 hover:text-emerald-300 truncate block">{{ $website->domain }}</a>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full border {{ $b['class'] }} px-2 py-0.5 text-[10px] font-bold shrink-0">
                        <span class="w-1.5 h-1.5 rounded-full {{ $b['dot'] }}"></span>{{ $b['label'] }}
                    </span>
                </div>

                @if($website->score !== null)
                    {{-- Score bar --}}
                    <div class="mt-4">
                        <div class="flex justify-between text-[11px] text-slate-400 mb-1">
                            <span>Security Score</span>
                            <b class="text-white">{{ $website->score }}/100</b>
                        </div>
                        <div class="h-2 rounded-full bg-slate-800 overflow-hidden">
                            <div class="h-full rounded-full {{ $website->score <= 40 ? 'bg-emerald-400' : ($website->score <= 60 ? 'bg-amber-400' : 'bg-red-400') }}"
                                 style="width: {{ $website->score }}%"></div>
                        </div>
                    </div>
                @else
                    <p class="mt-4 text-xs text-slate-500">Belum pernah discan.</p>
                @endif

                <div class="mt-4 flex items-center justify-between text-[11px] text-slate-500">
                    <span>{{ $website->last_scan_at ? 'Scan: '.$website->last_scan_at->diffForHumans() : 'Belum discan' }}</span>
                    <span class="rounded-md bg-slate-800 px-1.5 py-0.5">{{ \App\Models\Website::FREQUENCIES[$website->frequency] ?? $website->frequency }}</span>
                </div>
            </div>

            <div class="flex border-t border-slate-800 divide-x divide-slate-800 text-xs">
                <form method="POST" action="{{ route('websites.scan', [$website, 'full']) }}" class="flex-1">
                    @csrf
                    <button class="w-full py-2.5 font-semibold text-emerald-400 hover:bg-slate-800/60 transition">⚡ Scan Now</button>
                </form>
                <a href="{{ route('websites.show', $website) }}" class="flex-1 py-2.5 text-center font-semibold text-slate-300 hover:bg-slate-800/60 hover:text-white transition">View Report</a>
                <a href="{{ route('websites.edit', $website) }}" class="px-3.5 py-2.5 text-slate-400 hover:bg-slate-800/60 hover:text-white transition" title="Edit">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.4-9.4a2 2 0 112.8 2.8L11.5 17.3 8 18l.7-3.5 8.9-8.9z"/></svg>
                </a>
            </div>
        </div>
    @empty
        <div class="col-span-full rounded-2xl border border-dashed border-slate-800 p-10 text-center">
            <p class="text-4xl mb-3">🌐</p>
            <p class="text-slate-400 text-sm">Belum ada website. Klik "Tambah Website" untuk mulai monitoring keamanan.</p>
        </div>
    @endforelse
</div>

<div class="mt-6">{{ $websites->links() }}</div>
@endsection
