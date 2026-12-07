@extends('layouts.app')
@section('title', 'Karantina File')

@section('content')
<div>
    <h1 class="text-xl font-bold text-white">Karantina File</h1>
    <p class="text-sm text-slate-400 mt-0.5">File berbahaya dipindah keluar dari webroot — <b class="text-slate-300">tidak dihapus otomatis</b>. Pulihkan bila terbukti false positive.</p>
</div>

{{-- Statistik --}}
<div class="mt-5 grid grid-cols-3 gap-3">
    <a href="{{ route('quarantine.index', ['status' => 'quarantined']) }}"
       class="rounded-2xl border {{ $status === 'quarantined' ? 'border-purple-500/40 bg-purple-500/10' : 'border-slate-800 bg-slate-900/60' }} p-4 hover:border-purple-500/40 transition">
        <p class="text-2xl font-bold text-purple-400">{{ $stats['quarantined'] }}</p>
        <p class="text-[11px] text-slate-500 mt-0.5">🔒 sedang dikarantina</p>
    </a>
    <a href="{{ route('quarantine.index', ['status' => 'restored']) }}"
       class="rounded-2xl border {{ $status === 'restored' ? 'border-emerald-500/40 bg-emerald-500/10' : 'border-slate-800 bg-slate-900/60' }} p-4 hover:border-emerald-500/40 transition">
        <p class="text-2xl font-bold text-emerald-400">{{ $stats['restored'] }}</p>
        <p class="text-[11px] text-slate-500 mt-0.5">↩ dipulihkan</p>
    </a>
    <a href="{{ route('quarantine.index', ['status' => 'deleted']) }}"
       class="rounded-2xl border {{ $status === 'deleted' ? 'border-red-500/40 bg-red-500/10' : 'border-slate-800 bg-slate-900/60' }} p-4 hover:border-red-500/40 transition">
        <p class="text-2xl font-bold text-red-400">{{ $stats['deleted'] }}</p>
        <p class="text-[11px] text-slate-500 mt-0.5">🗑 dihapus permanen</p>
    </a>
</div>

{{-- Daftar --}}
<div class="mt-4 rounded-2xl border border-slate-800 bg-slate-900/60 overflow-hidden">
    @if($items->count())
        <div class="divide-y divide-slate-800/60">
            @foreach($items as $item)
                @php
                    $qb = $item->badge();
                    $svb = severity_badge($item->severity);
                    $canAct = auth()->user()->isAdmin() || ($item->website && $item->website->user_id === auth()->id());
                @endphp
                <div class="p-4 sm:px-5 hover:bg-slate-800/30 transition">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full border {{ $svb['class'] }} px-2 py-0.5 text-[10px] font-bold">{{ $svb['label'] }}</span>
                        <span class="rounded-full border {{ $qb['class'] }} px-2 py-0.5 text-[10px] font-bold">{{ $qb['label'] }}</span>
                        <p class="font-semibold text-white text-sm font-mono break-all">{{ $item->original_path }}</p>
                    </div>

                    <div class="mt-2 grid gap-1 text-xs text-slate-500 sm:grid-cols-2">
                        <p>🌐 {{ $item->website?->domain ?? '-' }} &bull; {{ $item->sizeLabel() }} &bull; SHA-256: <span class="font-mono">{{ substr($item->file_hash ?? '', 0, 16) }}…</span></p>
                        <p>⚠ {{ $item->reason }} @if($item->quarantined_at) &bull; dikarantina {{ $item->quarantined_at->format('d M Y H:i') }} @endif</p>
                        @if($item->restored_at)<p class="text-emerald-400/80">↩ dipulihkan {{ $item->restored_at->format('d M Y H:i') }}</p>@endif
                        @if($item->deleted_at)<p class="text-red-400/80">🗑 dihapus {{ $item->deleted_at->format('d M Y H:i') }}</p>@endif
                    </div>

                    @if($item->note)
                        <p class="mt-1.5 text-xs text-slate-400 italic">“{{ $item->note }}”</p>
                    @endif

                    @if($item->status === 'quarantined')
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            @if($canAct)
                                <form method="POST" action="{{ route('quarantine.restore', $item) }}"
                                      onsubmit="return confirm('Pulihkan file {{ $item->original_path }} ke lokasi asalnya?')">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-3 py-1.5 text-xs font-bold text-emerald-400 hover:bg-emerald-500/20 transition">
                                        ↩ Pulihkan
                                    </button>
                                </form>
                            @endif
                            @if(auth()->user()->isAdmin())
                                <form method="POST" action="{{ route('quarantine.destroy', $item) }}"
                                      onsubmit="return confirm('HAPUS PERMANEN file {{ $item->original_path }}?\\nTindakan ini tidak dapat dibatalkan.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-red-500/30 bg-red-500/10 px-3 py-1.5 text-xs font-bold text-red-400 hover:bg-red-500/20 transition">
                                        🗑 Hapus Permanen
                                    </button>
                                </form>
                            @endif
                            @if(!$canAct)
                                <span class="text-[11px] text-slate-500">Hanya admin/pemilik website yang dapat menindak file ini.</span>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @else
        <div class="px-5 py-12 text-center">
            @if($status === 'quarantined')
                <p class="text-3xl mb-2">✅</p>
                <p class="text-sm text-emerald-400 font-semibold">Tidak ada file yang sedang dikarantina.</p>
                <p class="text-xs text-slate-500 mt-1">File berbahaya bisa dikarantina dari halaman laporan scan (tombol 🔒 Karantina pada tiap ancaman).</p>
            @else
                <p class="text-sm text-slate-500">Belum ada riwayat pada kategori ini.</p>
            @endif
        </div>
    @endif
</div>

<div class="mt-4">{{ $items->links() }}</div>
@endsection
