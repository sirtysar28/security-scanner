{{-- Input password dengan tombol intip (show/hide).
    Variabel: $id, $name, $placeholder, $autocomplete, $value --}}
<div class="relative">
    <input id="{{ $id }}" name="{{ $name ?? 'password' }}" type="password" required
        autocomplete="{{ $autocomplete ?? 'current-password' }}"
        placeholder="{{ $placeholder ?? '••••••••' }}"
        value="{{ $value ?? '' }}"
        class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white placeholder-slate-600 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5 pr-12 tracking-wider">
    <button type="button" data-toggle-password="#{{ $id }}"
        class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-emerald-400 transition"
        aria-label="Tampilkan / sembunyikan password" tabindex="-1">
        {{-- Mata terbuka --}}
        <svg class="w-5 h-5 eye-open" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12S5.5 5.5 12 5.5 21.5 12 21.5 12 18.5 18.5 12 18.5 2.5 12 2.5 12z"/>
        </svg>
        {{-- Mata tertutup --}}
        <svg class="w-5 h-5 eye-closed hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13.9 9l2.5-2.5M11 13.9L8.5 16.4M3 3l18 18M10.5 6.2A9.8 9.8 0 0112 6c6.5 0 9.5 6 9.5 6a17 17 0 01-2.2 3M6.2 8.2A16.9 16.9 0 002.5 12S5.5 18 12 18c1.3 0 2.5-.2 3.5-.6M9.9 9.9a3 3 0 004.2 4.2"/>
        </svg>
    </button>
</div>
