@extends('layouts.app')
@section('title', 'Riwayat Scan')

@section('content')
<div class="flex items-center justify-between">
    <div>
        <h1 class="text-xl font-bold text-white">Riwayat Scan</h1>
        <p class="text-sm text-slate-400 mt-0.5">{{ $scans->total() }} scan tercatat</p>
    </div>
    <a href="{{ route('websites.create') }}" class="inline-flex sm:hidden items-center gap-2 rounded-xl bg-emerald-500 px-4 py-2.5 text-sm font-bold text-slate-950">
        + Scan
    </a>
</div>

<div class="mt-5 rounded-2xl border border-slate-800 bg-slate-900/60 overflow-hidden">
    @if($scans->count())
        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[680px]">
                <thead>
                    <tr class="text-left text-[11px] uppercase tracking-wider text-slate-500 border-b border-slate-800 bg-slate-900/80">
                        <th class="px-5 py-3">Kode</th>
                        <th class="px-3 py-3">Website</th>
                        <th class="px-3 py-3">Tipe</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3">Skor</th>
                        <th class="px-3 py-3">Ancaman</th>
                        <th class="px-3 py-3">File</th>
                        <th class="px-3 py-3">Durasi</th>
                        <th class="px-3 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @foreach($scans as $scan)
                        @php $sb = status_badge($scan->status); @endphp
                        <tr class="hover:bg-slate-800/40">
                            <td class="px-5 py-3 font-mono text-xs text-slate-300 whitespace-nowrap">{{ $scan->code }}</td>
                            <td class="px-3 py-3 text-white truncate max-w-[160px]">{{ $scan->website?->domain ?? '-' }}</td>
                            <td class="px-3 py-3 text-xs uppercase text-slate-400">{{ $scan->scan_type }}</td>
                            <td class="px-3 py-3"><span class="rounded-full border {{ $sb['class'] }} px-2 py-0.5 text-[10px] font-bold">{{ $sb['label'] }}</span></td>
                            <td class="px-3 py-3 font-bold {{ $scan->score !== null && $scan->score > 60 ? 'text-red-400' : 'text-slate-200' }}">{{ $scan->score ?? '-' }}</td>
                            <td class="px-3 py-3 {{ $scan->threats_found > 0 ? 'text-red-400 font-semibold' : 'text-emerald-400' }}">{{ $scan->threats_found }}</td>
                            <td class="px-3 py-3 text-slate-400">{{ $scan->files_scanned }}</td>
                            <td class="px-3 py-3 text-xs text-slate-500 whitespace-nowrap">{{ $scan->durationLabel() }}</td>
                            <td class="px-3 py-3 text-right"><a href="{{ route('scans.show', $scan) }}" class="text-xs text-emerald-400 hover:text-emerald-300 font-semibold whitespace-nowrap">Laporan &rarr;</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="p-10 text-center">
            <p class="text-4xl mb-3">🗂️</p>
            <p class="text-slate-400 text-sm">Belum ada scan. Tambahkan website lalu jalankan "Scan Now".</p>
        </div>
    @endif
</div>

<div class="mt-6">{{ $scans->links() }}</div>
@endsection
