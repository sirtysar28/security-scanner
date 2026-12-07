{{-- Input captcha dengan gambar yang bisa di-refresh --}}
@props(['label' => 'Kode Keamanan (Captcha)'])
<div>
    <label for="captcha" class="block text-sm font-medium text-slate-300 mb-1.5">{{ $label }} <span class="text-red-400">*</span></label>
    <div class="flex gap-2">
        <input id="captcha" name="captcha" type="text" required autocomplete="off"
            placeholder="Ketik kode di sebelah"
            class="flex-1 min-w-0 rounded-xl border border-slate-700 bg-slate-800/70 text-white placeholder-slate-500 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none font-mono tracking-[0.25em] uppercase text-center text-lg py-2.5"
            value="{{ old('captcha') }}">
        <button type="button" id="captcha-refresh" title="Klik gambar untuk ganti kode"
            class="shrink-0 rounded-xl border border-slate-700 bg-slate-800/70 p-0.5 overflow-hidden hover:border-emerald-500/50 transition">
            <img src="{{ route('captcha') }}" alt="Captcha" id="captcha-image"
                 style="width:160px;height:56px;object-fit:fill" width="160" height="56"
                 class="rounded-xl">
        </button>
        <button type="button" id="captcha-reload" title="Muat ulang"
            class="shrink-0 grid place-items-center rounded-xl border border-slate-700 bg-slate-800/70 text-slate-400 hover:text-emerald-400 hover:border-emerald-500/50 transition w-12">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.6M20 20v-5h-.6M20 9A8 8 0 006.3 6.3M4 15a8 8 0 0013.7 2.7"/>
            </svg>
        </button>
    </div>
    @error('captcha') <p class="mt-1.5 text-sm text-red-400">{{ $message }}</p> @enderror
</div>
