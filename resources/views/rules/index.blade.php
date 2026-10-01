@extends('layouts.app')
@section('title', 'Rule Deteksi')

@section('content')
<div class="flex items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-white">Rule Deteksi (YARA-style)</h1>
        <p class="text-sm text-slate-400 mt-0.5">Signature kustom untuk pattern engine — semua pattern (satu regex per baris) harus cocok dalam satu file</p>
    </div>
    <a href="{{ route('rules.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-emerald-500 px-4 py-2.5 text-sm font-bold text-slate-950 hover:bg-emerald-400 transition shrink-0">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        <span class="hidden sm:inline">Rule</span> Baru
    </a>
</div>

<div class="mt-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
    @forelse($rules as $rule)
        <div class="rounded-2xl border {{ $rule->enabled ? 'border-slate-800' : 'border-slate-800/50 opacity-60' }} bg-slate-900/60 p-5">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-bold text-white truncate">{{ $rule->name }}</p>
                    <p class="text-[11px] text-slate-500 mt-0.5">{{ \App\Models\DetectionRule::CATEGORIES[$rule->category] ?? $rule->category }} &bull; {{ $rule->file_types }}</p>
                </div>
                <form method="POST" action="{{ route('rules.toggle', $rule) }}">
                    @csrf
                    <button class="w-10 h-5.5 rounded-full transition-colors relative {{ $rule->enabled ? 'bg-emerald-500' : 'bg-slate-700' }}" style="width:2.5rem;height:1.375rem">
                        <span class="absolute top-0.5 w-4.5 h-4.5 rounded-full bg-white transition-all" style="width:1.125rem;height:1.125rem;{{ $rule->enabled ? 'left:1.25rem' : 'left:0.125rem' }}"></span>
                    </button>
                </form>
            </div>
            @php $sb = severity_badge($rule->severity); @endphp
            <span class="inline-block mt-2 rounded-full border {{ $sb['class'] }} px-2 py-0.5 text-[10px] font-bold">{{ $sb['label'] }}</span>
            <pre class="mt-3 rounded-xl bg-slate-950 border border-slate-800 p-3 text-[11px] text-slate-400 overflow-x-auto max-h-28">{{ $rule->patterns }}</pre>
            @if($rule->description)<p class="mt-2 text-xs text-slate-500">{{ $rule->description }}</p>@endif
            <div class="mt-4 flex justify-end gap-2">
                <a href="{{ route('rules.edit', $rule) }}" class="text-xs rounded-lg border border-slate-700 px-3 py-1.5 text-slate-300 hover:border-emerald-500/50 hover:text-emerald-400 transition">Edit</a>
                <form method="POST" action="{{ route('rules.destroy', $rule) }}" onsubmit="return confirm('Hapus rule ini?')">
                    @csrf @method('DELETE')
                    <button class="text-xs rounded-lg border border-red-500/30 px-3 py-1.5 text-red-400 hover:bg-red-500/10 transition">Hapus</button>
                </form>
            </div>
        </div>
    @empty
        <div class="col-span-full rounded-2xl border border-dashed border-slate-800 p-10 text-center">
            <p class="text-4xl mb-3">📐</p>
            <p class="text-slate-400 text-sm">Belum ada rule kustom.</p>
        </div>
    @endforelse
</div>

<div class="mt-6">{{ $rules->links() }}</div>
@endsection
