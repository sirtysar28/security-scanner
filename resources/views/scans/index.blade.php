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
                            <td class="px-3 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('scans.show', $scan) }}" class="text-xs text-emerald-400 hover:text-emerald-300 font-semibold" title="Lihat laporan">Laporan</a>
                                    @if(in_array($scan->status, ['completed', 'failed']))
                                        <a href="{{ route('scans.pdf', $scan) }}" class="inline-flex items-center gap-1 rounded-lg border border-red-500/30 bg-red-500/10 px-2 py-1 text-[10px] font-bold text-red-400 hover:bg-red-500/20 transition" title="Export laporan ke PDF">
                                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C7 2 3 3.5 3 5.5v13C3 20.5 7 22 12 22s9-1.5 9-3.5v-13C21 3.5 17 2 12 2zm0 2c4.4 0 7 1.2 7 1.5S16.4 7 12 7 5 5.8 5 5.5 7.6 4 12 4zM5 7.9c1.9.9 4.5 1.3 7 1.3s5.1-.4 7-1.3V11c0 .3-2.6 1.5-7 1.5S5 11.3 5 11V7.9zm0 5.4c1.9.9 4.5 1.3 7 1.3s5.1-.4 7-1.3V18.5c0 .3-2.6 1.5-7 1.5s-7-1.2-7-1.5v-5.2z"/></svg>
                                            PDF
                                        </a>
                                    @endif
                                    <form method="POST" action="{{ route('scans.destroy', $scan) }}" onsubmit="return confirm('Hapus riwayat scan {{ $scan->code }}? Semua data laporan dan ancamannya juga akan terhapus.')" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-slate-700 bg-slate-800/60 px-2 py-1 text-[10px] font-bold text-slate-400 hover:bg-red-500/20 hover:text-red-400 hover:border-red-500/30 transition" title="Hapus riwayat scan">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.9 12.6a2 2 0 01-2 1.9H7.9a2 2 0 01-2-1.9L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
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
