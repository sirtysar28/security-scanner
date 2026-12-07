@extends('layouts.app')
@section('title', 'Laporan '.$scan->code)

@section('content')
@php
    $b = risk_badge($scan->risk_level);
    $breakdown = $scan->summary['breakdown'] ?? [];
    $breakdownLabels = [
        'malware' => 'Deteksi Malware',
        'integrity' => 'Integritas File',
        'suspicious' => 'Fungsi Mencurigakan',
        'headers' => 'Security Headers',
        'ssl' => 'SSL / HTTPS',
        'blacklist' => 'Blacklist',
    ];
@endphp

<div class="flex items-center gap-3 mb-5">
    <a href="{{ route('scans.index') }}" class="p-2 -ml-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
    </a>
    <div class="min-w-0 flex-1">
        <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-xl font-bold text-white">Laporan <span class="font-mono">{{ $scan->code }}</span></h1>
            <span class="inline-flex items-center gap-1.5 rounded-full border {{ $b['class'] }} px-2.5 py-0.5 text-[10px] font-bold">
                <span class="w-1.5 h-1.5 rounded-full {{ $b['dot'] }}"></span>{{ $b['label'] }}
            </span>
        </div>
        <p class="text-sm text-slate-400">{{ $scan->website?->domain }} &bull; {{ $scan->started_at?->format('d M Y H:i') }} &bull; durasi {{ $scan->durationLabel() }}</p>
    </div>
    @if($scan->status === 'completed')
        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('scans.pdf', $scan) }}" class="hidden sm:inline-flex items-center gap-2 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-2.5 text-sm font-bold text-red-400 hover:bg-red-500/20 transition" title="Download laporan dalam format PDF">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C7 2 3 3.5 3 5.5v13C3 20.5 7 22 12 22s9-1.5 9-3.5v-13C21 3.5 17 2 12 2zm0 2c4.4 0 7 1.2 7 1.5S16.4 7 12 7 5 5.8 5 5.5 7.6 4 12 4zM5 7.9c1.9.9 4.5 1.3 7 1.3s5.1-.4 7-1.3V11c0 .3-2.6 1.5-7 1.5S5 11.3 5 11V7.9zm0 5.4c1.9.9 4.5 1.3 7 1.3s5.1-.4 7-1.3V18.5c0 .3-2.6 1.5-7 1.5s-7-1.2-7-1.5v-5.2z"/></svg>
                Export PDF
            </a>
            <form method="POST" action="{{ route('websites.scan', [$scan->website_id, 'full']) }}">
                @csrf
                <button class="hidden sm:inline-block rounded-xl bg-emerald-500 px-4 py-2.5 text-sm font-bold text-slate-950 hover:bg-emerald-400 transition">Scan Ulang</button>
            </form>
        </div>
    @endif
</div>

<div class="sm:hidden -mt-2 mb-5 flex gap-2">
    @if($scan->status === 'completed')
        <a href="{{ route('scans.pdf', $scan) }}" class="flex-1 inline-flex items-center justify-center gap-2 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-2.5 text-sm font-bold text-red-400">
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C7 2 3 3.5 3 5.5v13C3 20.5 7 22 12 22s9-1.5 9-3.5v-13C21 3.5 17 2 12 2zm0 2c4.4 0 7 1.2 7 1.5S16.4 7 12 7 5 5.8 5 5.5 7.6 4 12 4zM5 7.9c1.9.9 4.5 1.3 7 1.3s5.1-.4 7-1.3V11c0 .3-2.6 1.5-7 1.5S5 11.3 5 11V7.9zm0 5.4c1.9.9 4.5 1.3 7 1.3s5.1-.4 7-1.3V18.5c0 .3-2.6 1.5-7 1.5s-7-1.2-7-1.5v-5.2z"/></svg>
            Export PDF
        </a>
    @endif
    <form method="POST" action="{{ route('scans.destroy', $scan) }}" onsubmit="return confirm('Hapus riwayat scan {{ $scan->code }}? Semua data laporan dan ancamannya juga akan terhapus.')" class="flex-1">
        @csrf @method('DELETE')
        <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-xl border border-slate-700 bg-slate-800/60 px-4 py-2.5 text-sm font-bold text-slate-300 hover:bg-red-500/20 hover:text-red-400 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.9 12.6a2 2 0 01-2 1.9H7.9a2 2 0 01-2-1.9L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            Hapus Riwayat
        </button>
    </form>
</div>

@if($scan->status === 'failed')
    <div class="rounded-2xl border border-red-500/30 bg-red-500/10 p-5 text-sm text-red-300">
        <b>Scan gagal:</b> {{ $scan->error_message }}
    </div>
@elseif($scan->status === 'running')
    <div data-scan-running class="rounded-2xl border border-blue-500/30 bg-blue-500/10 p-5 text-sm text-blue-300 flex items-center gap-3">
        <svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
        Scan sedang berjalan… muat ulang halaman untuk melihat hasil.
    </div>
@endif

@if($scan->status === 'completed')

    {{-- ===== Skor & breakdown ===== --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <div class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5 xl:col-span-2">
            <h3 class="text-sm font-semibold text-white mb-4">Website Security Score</h3>

            {{-- Bar skor besar --}}
            <div class="flex items-center gap-4">
                <p class="text-5xl font-black text-white leading-none shrink-0">{{ $scan->score }}<span class="text-lg text-slate-500 font-semibold">/100</span></p>
                <div class="flex-1 min-w-0">
                    <div class="h-4 rounded-full bg-slate-800 overflow-hidden flex">
                        <div class="h-full {{ $scan->score <= 20 ? 'bg-emerald-400' : ($scan->score <= 40 ? 'bg-sky-400' : ($scan->score <= 60 ? 'bg-amber-400' : ($scan->score <= 80 ? 'bg-orange-400' : 'bg-red-400'))) }} transition-all" style="width: {{ $scan->score }}%"></div>
                    </div>
                    <div class="flex justify-between text-[10px] text-slate-600 mt-1 font-mono">
                        <span>0 SAFE</span><span>40</span><span>60</span><span>80</span><span>CRIT 100</span>
                    </div>
                </div>
            </div>

            {{-- Breakdown --}}
            <div class="mt-5 space-y-2.5">
                @foreach($breakdownLabels as $key => $label)
                    @php $val = (int) ($breakdown[$key] ?? 0); @endphp
                    <div class="flex items-center gap-3 text-sm">
                        <span class="w-44 shrink-0 text-slate-400">{{ $label }}</span>
                        <div class="flex-1 h-2 rounded-full bg-slate-800 overflow-hidden">
                            <div class="h-full rounded-full {{ $val === 0 ? 'bg-emerald-400/70' : ($val >= 15 ? 'bg-red-400' : ($val >= 8 ? 'bg-orange-400' : 'bg-amber-400')) }}" style="width: {{ min(100, $val * 4) }}%"></div>
                        </div>
                        <span class="w-12 text-right font-mono text-xs {{ $val === 0 ? 'text-emerald-400' : 'text-slate-300' }}">-{{ $val }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Ringkasan & engine --}}
        <div class="space-y-4">
            <div class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5">
                <h3 class="text-sm font-semibold text-white mb-3">Ringkasan</h3>
                <dl class="grid grid-cols-2 gap-3 text-center">
                    <div class="rounded-xl bg-slate-800/40 p-3">
                        <p class="text-2xl font-bold text-white">{{ $scan->files_scanned }}</p>
                        <p class="text-[11px] text-slate-500">file discan</p>
                    </div>
                    <div class="rounded-xl bg-slate-800/40 p-3">
                        <p class="text-2xl font-bold {{ $scan->threats_found ? 'text-red-400' : 'text-emerald-400' }}">{{ $scan->threats_found }}</p>
                        <p class="text-[11px] text-slate-500">ancaman</p>
                    </div>
                </dl>
                @if($scan->summary['integrity'] ?? null)
                    <dl class="mt-3 space-y-1.5 text-xs">
                        <div class="flex justify-between"><dt class="text-slate-500">File OK</dt><dd class="text-emerald-400">{{ $scan->summary['integrity']['ok'] ?? 0 }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">File berubah</dt><dd class="text-orange-400">{{ $scan->summary['integrity']['modified'] ?? 0 }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">File baru</dt><dd class="text-orange-400">{{ $scan->summary['integrity']['new'] ?? 0 }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">File hilang</dt><dd class="text-slate-400">{{ $scan->summary['integrity']['removed'] ?? 0 }}</dd></div>
                    </dl>
                @endif
            </div>

            <div class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5">
                <h3 class="text-sm font-semibold text-white mb-3">Engine</h3>
                <div class="space-y-2">
                    @foreach(($scan->engines ?? []) as $name => $info)
                        @php
                            $st = $info['status'] ?? 'ok';
                            $stClass = $st === 'ok' ? 'text-emerald-400 bg-emerald-500/10 border-emerald-500/30'
                                : ($st === 'skipped' ? 'text-slate-400 bg-slate-500/10 border-slate-600/40'
                                : 'text-amber-400 bg-amber-500/10 border-amber-500/30');
                        @endphp
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-mono uppercase text-slate-300">{{ $name }}</span>
                            <span class="rounded-full border {{ $stClass }} px-2 py-0.5 text-[10px] font-bold" title="{{ $info['detail'] ?? '' }}">{{ $st }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- ===== URL / SSL / Header ===== --}}
    @if(($url = $scan->summary['url'] ?? null) && ($url['headers'] ?? []))
        <div class="mt-4 grid grid-cols-1 xl:grid-cols-2 gap-4">
            <div class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5">
                <h3 class="text-sm font-semibold text-white mb-3">Security Headers</h3>
                <div class="space-y-2">
                    @foreach($url['headers'] as $h)
                        <div class="flex items-start justify-between gap-3 rounded-xl bg-slate-800/40 p-3">
                            <div class="min-w-0">
                                <p class="text-sm text-white font-medium">{{ $h['label'] }}</p>
                                @if($h['present'])
                                    <p class="text-[11px] text-slate-500 font-mono truncate mt-0.5" title="{{ $h['value'] }}">{{ $h['value'] }}</p>
                                @else
                                    <p class="text-[11px] text-slate-500 mt-0.5">{{ $h['fix'] }}</p>
                                @endif
                            </div>
                            <span class="shrink-0">{{ $h['present'] ? '✅' : '❌' }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5">
                <h3 class="text-sm font-semibold text-white mb-3">Konektivitas &amp; SSL</h3>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Status HTTP</dt><dd class="font-mono">{{ $url['http_status'] ?? '-' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">DNS</dt><dd class="font-mono text-xs">{{ $url['dns_resolves'] ? ($url['dns_ip'] ?? 'resolve ok') : 'GAGAL' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Waktu respons</dt><dd class="font-mono">{{ $url['load_time_ms'] ?? '-' }} ms</dd></div>
                    @if($url['ssl'])
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Sertifikat</dt>
                            <dd class="{{ ($url['ssl']['valid'] ?? false) ? 'text-emerald-400' : 'text-red-400' }} text-right">
                                {{ ($url['ssl']['valid'] ?? false) ? '✓ Valid' : '✗ Bermasalah' }}
                                <span class="block text-[11px] text-slate-500">{{ $url['ssl']['reason'] ?? '' }}</span>
                            </dd>
                        </div>
                        @if($url['ssl']['issuer'] ?? null)
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Issuer</dt><dd class="text-slate-300">{{ $url['ssl']['issuer'] }}</dd></div>
                        @endif
                    @endif
                    @if($url['blacklisted'] !== null && $url['blacklisted'])
                        <div class="rounded-xl border border-red-500/30 bg-red-500/10 p-3 text-xs text-red-300">🚨 URL terdaftar di Google Safe Browsing blacklist!</div>
                    @endif
                    @foreach($url['errors'] ?? [] as $err)
                        <p class="text-xs text-amber-400">⚠ {{ $err }}</p>
                    @endforeach
                </dl>
            </div>
        </div>
    @endif

    {{-- ===== Threats ===== --}}
    <div class="mt-4 rounded-2xl border border-slate-800 bg-slate-900/60 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-800">
            <h3 class="text-sm font-semibold text-white">Ancaman Ditemukan ({{ $threats->total() }})</h3>
        </div>
        @if($threats->count())
            <div class="divide-y divide-slate-800/60">
                @foreach($threats as $threat)
                    @php $sb = severity_badge($threat->severity); @endphp
                    <div class="p-4 sm:px-5 hover:bg-slate-800/30 transition">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full border {{ $sb['class'] }} px-2 py-0.5 text-[10px] font-bold">{{ $sb['label'] }}</span>
                            <span class="rounded-full bg-slate-800 px-2 py-0.5 text-[10px] font-mono text-slate-400 uppercase">{{ $threat->engine }}</span>
                            <p class="font-semibold text-white text-sm">{{ $threat->threat_type }}</p>
                            <div class="ml-auto flex items-center gap-2">
                                @if($threat->file_path && $scan->website?->scan_path)
                                    @if(in_array($threat->file_path, $quarantinedPaths))
                                        <span class="rounded-full border border-purple-500/30 bg-purple-500/15 px-2 py-0.5 text-[10px] font-bold text-purple-400" title="File sudah dipindahkan ke area karantina">🔒 DIKARANTINA</span>
                                    @elseif($canQuarantine)
                                        <form method="POST" action="{{ route('threats.quarantine', $threat) }}" onsubmit="return confirm('Karantina file {{ $threat->file_path }}?\nFile akan DIPINDAHKAN keluar dari webroot ke area karantina (tidak dihapus) dan dapat dipulihkan kembali.')">
                                            @csrf
                                            <button type="submit" class="rounded-lg border border-purple-500/30 bg-purple-500/10 px-2 py-1 text-[10px] font-bold text-purple-400 hover:bg-purple-500/20 transition" title="Pindahkan file ke area karantina">🔒 Karantina</button>
                                        </form>
                                    @endif
                                @endif
                                <form method="POST" action="{{ route('threats.update', [$scan, $threat]) }}">
                                    @csrf @method('PATCH')
                                    <select name="status" onchange="this.form.submit()"
                                        class="rounded-lg border border-slate-700 bg-slate-800 text-xs text-slate-300 px-2 py-1 focus:border-emerald-500 outline-none">
                                        @foreach(['open' => 'Terbuka', 'acknowledged' => 'Ditinjau', 'resolved' => 'Selesai', 'false_positive' => 'False Positive'] as $val => $lbl)
                                            <option value="{{ $val }}" @selected($threat->status === $val)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </div>
                        </div>
                        <p class="mt-1.5 text-sm text-slate-400">{{ $threat->description }}</p>
                        @if($threat->file_path)
                            <p class="mt-1 text-xs font-mono text-slate-500">📁 {{ $threat->file_path }}@if($threat->line):{{ $threat->line }}@endif</p>
                        @endif
                        @if($threat->match_snippet)
                            <details class="mt-2 group">
                                <summary class="text-xs text-emerald-400 cursor-pointer select-none hover:text-emerald-300">Lihat cuplikan kode</summary>
                                <pre class="mt-1.5 rounded-xl bg-slate-950 border border-slate-800 p-3 text-[11px] text-slate-400 overflow-x-auto whitespace-pre">{{ $threat->match_snippet }}</pre>
                            </details>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <p class="px-5 py-8 text-sm text-emerald-400 text-center">✅ Tidak ada ancaman ditemukan.</p>
        @endif
    </div>

    {{-- ===== Files ===== --}}
    <div class="mt-4 rounded-2xl border border-slate-800 bg-slate-900/60 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 border-b border-slate-800">
            <h3 class="text-sm font-semibold text-white">File Discan ({{ $files->total() }})</h3>
            <div class="flex gap-1.5 text-xs">
                <a href="{{ route('scans.show', $scan) }}" class="rounded-lg px-2.5 py-1 {{ !request('filter_files') ? 'bg-emerald-500/20 text-emerald-400' : 'text-slate-400 hover:bg-slate-800' }}">Semua</a>
                @foreach(['infected', 'suspicious', 'new', 'modified', 'clean'] as $f)
                    <a href="{{ route('scans.show', ['scan' => $scan, 'filter_files' => $f]) }}"
                       class="rounded-lg px-2.5 py-1 {{ request('filter_files') === $f ? 'bg-emerald-500/20 text-emerald-400' : 'text-slate-400 hover:bg-slate-800' }}">{{ ucfirst($f) }}</a>
                @endforeach
            </div>
        </div>
        @if($files->count())
            <div class="overflow-x-auto">
                <table class="w-full text-sm min-w-[620px]">
                    <thead>
                        <tr class="text-left text-[11px] uppercase tracking-wider text-slate-500 border-b border-slate-800 bg-slate-900/80">
                            <th class="px-5 py-3">File</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="px-3 py-3">Ukuran</th>
                            <th class="px-3 py-3">Risk</th>
                            <th class="px-3 py-3">SHA-256</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        @foreach($files as $file)
                            @php $sb = status_badge($file->status); @endphp
                            <tr class="hover:bg-slate-800/40">
                                <td class="px-5 py-2.5 font-mono text-xs text-slate-300 max-w-[280px] truncate" title="{{ $file->file_path }}">{{ $file->file_path }}</td>
                                <td class="px-3 py-2.5"><span class="rounded-full border {{ $sb['class'] }} px-2 py-0.5 text-[10px] font-bold">{{ $sb['label'] }}</span></td>
                                <td class="px-3 py-2.5 text-xs text-slate-400 whitespace-nowrap">{{ $file->sizeLabel() }}</td>
                                <td class="px-3 py-2.5">
                                    <div class="flex items-center gap-2">
                                        <div class="w-14 h-1.5 rounded-full bg-slate-800 overflow-hidden"><div class="h-full {{ $file->risk_score >= 50 ? 'bg-red-400' : ($file->risk_score > 0 ? 'bg-amber-400' : 'bg-emerald-400') }}" style="width: {{ $file->risk_score }}%"></div></div>
                                        <span class="text-xs font-mono text-slate-400">{{ $file->risk_score }}</span>
                                    </div>
                                </td>
                                <td class="px-3 py-2.5 font-mono text-[10px] text-slate-600">{{ substr($file->file_hash, 0, 16) }}…</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="px-5 py-8 text-sm text-slate-500 text-center">Tidak ada file pada filter ini.</p>
        @endif
    </div>

    <div class="mt-6">{{ $threats->appends(request()->query())->links() }}</div>
@endif
@endsection
