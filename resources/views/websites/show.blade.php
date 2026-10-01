@extends('layouts.app')
@section('title', $website->domain)

@section('content')
@php $b = risk_badge($website->risk_level); @endphp

<div class="flex flex-col sm:flex-row sm:items-center gap-3 mb-5">
    <a href="{{ route('websites.index') }}" class="p-2 -ml-2 self-start rounded-lg text-slate-400 hover:text-white hover:bg-slate-800">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
    </a>
    <div class="min-w-0 flex-1">
        <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-xl font-bold text-white truncate">{{ $website->name }}</h1>
            <span class="inline-flex items-center gap-1.5 rounded-full border {{ $b['class'] }} px-2.5 py-0.5 text-[10px] font-bold">
                <span class="w-1.5 h-1.5 rounded-full {{ $b['dot'] }}"></span>{{ $b['label'] }}
            </span>
        </div>
        <p class="text-sm text-slate-400 font-mono">{{ $website->domain }} &bull; scan terakhir {{ $website->last_scan_at?->diffForHumans() ?? 'belum pernah' }}</p>
    </div>
    <div class="flex gap-2 shrink-0">
        <form method="POST" action="{{ route('websites.scan', [$website, 'full']) }}">
            @csrf
            <button class="rounded-xl bg-emerald-500 px-4 py-2.5 text-sm font-bold text-slate-950 hover:bg-emerald-400 transition whitespace-nowrap">⚡ Scan Now</button>
        </form>
        <a href="{{ route('websites.edit', $website) }}" class="grid place-items-center rounded-xl border border-slate-700 px-4 py-2.5 text-slate-300 hover:text-white hover:border-slate-500 transition" title="Edit">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.4-9.4a2 2 0 112.8 2.8L11.5 17.3 8 18l.7-3.5 8.9-8.9z"/></svg>
        </a>
    </div>
</div>

{{-- Skor + meta --}}
<div class="grid grid-cols-1 lg:grid-cols-4 gap-4">
    <div class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5 lg:col-span-1">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Security Score</p>
        <div class="mt-2 flex items-end gap-2">
            <p class="text-5xl font-black text-white leading-none">{{ $website->score ?? '-' }}</p>
            <p class="text-sm text-slate-500 mb-1">/100</p>
        </div>
        @if($website->score !== null)
            <div class="mt-3 h-2 rounded-full bg-slate-800 overflow-hidden">
                <div class="h-full rounded-full {{ $website->score <= 40 ? 'bg-emerald-400' : ($website->score <= 60 ? 'bg-amber-400' : 'bg-red-400') }}" style="width: {{ $website->score }}%"></div>
            </div>
        @endif
        <dl class="mt-4 space-y-2 text-sm">
            <div class="flex justify-between gap-3"><dt class="text-slate-500">Frekuensi</dt><dd class="text-slate-200 text-right">{{ \App\Models\Website::FREQUENCIES[$website->frequency] ?? $website->frequency }}</dd></div>
            <div class="flex justify-between gap-3"><dt class="text-slate-500">Status</dt><dd>{{ ucfirst($website->status) }}</dd></div>
            <div class="flex justify-between gap-3"><dt class="text-slate-500">Scan path</dt><dd class="font-mono text-xs text-slate-300 text-right truncate max-w-[10rem]" title="{{ $website->scan_path }}">{{ $website->scan_path ?? '-' }}</dd></div>
            <div class="flex justify-between gap-3"><dt class="text-slate-500">URL</dt><dd class="font-mono text-xs text-slate-300 text-right truncate max-w-[10rem]">{{ $website->url ?? '-' }}</dd></div>
        </dl>
    </div>

    {{-- File integrity --}}
    <div class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5 lg:col-span-3">
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <div>
                <h3 class="text-sm font-semibold text-white">File Integrity Monitoring</h3>
                <p class="text-xs text-slate-500 mt-0.5">Perubahan file berdasarkan baseline SHA-256</p>
            </div>
            @if($integrity->count())
                <form method="POST" action="{{ route('websites.reset-baseline', $website) }}" onsubmit="return confirm('Reset baseline integritas? Scan berikutnya akan menganggap semua file sebagai baru.')">
                    @csrf
                    <button class="text-xs rounded-lg border border-slate-700 px-3 py-1.5 text-slate-400 hover:text-white hover:border-slate-500 transition">Reset Baseline</button>
                </form>
            @endif
        </div>
        @if($integrity->count())
            <div class="mt-3 overflow-x-auto -mx-5 px-5">
                <table class="w-full text-sm min-w-[480px]">
                    <thead>
                        <tr class="text-left text-[11px] uppercase tracking-wider text-slate-500 border-b border-slate-800">
                            <th class="py-2 pr-3">File</th>
                            <th class="py-2 px-3">Status</th>
                            <th class="py-2 px-3">Terlihat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        @foreach($integrity->take(12) as $file)
                            @php $sb = status_badge($file->status); @endphp
                            <tr>
                                <td class="py-2 pr-3 font-mono text-xs text-slate-300">{{ $file->file_path }}</td>
                                <td class="py-2 px-3"><span class="rounded-full border {{ $sb['class'] }} px-2 py-0.5 text-[10px] font-bold">{{ $sb['label'] }}</span></td>
                                <td class="py-2 px-3 text-xs text-slate-500 whitespace-nowrap">{{ $file->last_seen_at?->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($integrity->count() > 12)<p class="mt-2 text-xs text-slate-500">+ {{ $integrity->count() - 12 }} file lainnya…</p>@endif
        @else
            <p class="mt-4 text-sm text-slate-500">Tidak ada perubahan file terdeteksi {{ $website->last_scan_at ? 'sejak '.$website->last_scan_at->diffForHumans() : '' }}.</p>
        @endif
    </div>
</div>

{{-- Riwayat scan --}}
<div class="mt-4 rounded-2xl border border-slate-800 bg-slate-900/60 overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-800">
        <h3 class="text-sm font-semibold text-white">Riwayat Scan</h3>
    </div>
    @if($scans->count())
        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[560px]">
                <thead>
                    <tr class="text-left text-[11px] uppercase tracking-wider text-slate-500 border-b border-slate-800">
                        <th class="px-5 py-2.5">Kode</th>
                        <th class="px-3 py-2.5">Tipe</th>
                        <th class="px-3 py-2.5">Status</th>
                        <th class="px-3 py-2.5">Skor</th>
                        <th class="px-3 py-2.5">Ancaman</th>
                        <th class="px-3 py-2.5">Waktu</th>
                        <th class="px-3 py-2.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @foreach($scans as $scan)
                        @php $sb = status_badge($scan->status); $rb = risk_badge($scan->risk_level); @endphp
                        <tr class="hover:bg-slate-800/40">
                            <td class="px-5 py-3 font-mono text-xs text-slate-300">{{ $scan->code }}</td>
                            <td class="px-3 py-3 text-xs uppercase text-slate-400">{{ $scan->scan_type }}</td>
                            <td class="px-3 py-3"><span class="rounded-full border {{ $sb['class'] }} px-2 py-0.5 text-[10px] font-bold">{{ $sb['label'] }}</span></td>
                            <td class="px-3 py-3"><span class="font-bold {{ $scan->score !== null && $scan->score > 60 ? 'text-red-400' : 'text-slate-200' }}">{{ $scan->score ?? '-' }}</span></td>
                            <td class="px-3 py-3 {{ $scan->threats_found > 0 ? 'text-red-400 font-semibold' : 'text-emerald-400' }}">{{ $scan->threats_found }}</td>
                            <td class="px-3 py-3 text-xs text-slate-500 whitespace-nowrap">{{ $scan->created_at->format('d M H:i') }}</td>
                            <td class="px-3 py-3 text-right"><a href="{{ route('scans.show', $scan) }}" class="text-xs text-emerald-400 hover:text-emerald-300 font-semibold">Laporan &rarr;</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="px-5 py-8 text-sm text-slate-500 text-center">Belum ada scan untuk website ini.</p>
    @endif
</div>

{{-- Hapus --}}
<div class="mt-6 flex justify-end">
    <form method="POST" action="{{ route('websites.destroy', $website) }}" onsubmit="return confirm('Hapus website ini beserta seluruh riwayat scan & baseline? Tindakan tidak dapat dibatalkan.')">
        @csrf @method('DELETE')
        <button class="text-xs rounded-xl border border-red-500/30 text-red-400 px-4 py-2 hover:bg-red-500/10 transition">Hapus Website</button>
    </form>
</div>
@endsection
