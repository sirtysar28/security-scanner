@extends('layouts.guest')

@section('content')
    <div class="text-center mb-6">
        <div class="mx-auto w-12 h-12 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 grid place-items-center text-emerald-400 mb-3">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a4 4 0 11-3.8 5.3L7 16.4V20h-3.6v-3.6L11 8.8A4 4 0 0115 7z"/></svg>
        </div>
        <h2 class="text-lg font-bold text-white">Lupa Password?</h2>
        <p class="text-sm text-slate-400 mt-1">Masukkan email akun Anda. Kami akan mengirim tautan reset password (berlaku 60 menit).</p>
    </div>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-300 mb-1.5">Email Terdaftar <span class="text-red-400">*</span></label>
            <input id="email" name="email" type="email" required autofocus autocomplete="username" placeholder="nama@perusahaan.com"
                class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white placeholder-slate-500 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5"
                value="{{ old('email') }}">
            @error('email') <p class="mt-1.5 text-sm text-red-400">{{ $message }}</p> @enderror
        </div>

        @include('partials.captcha')

        <button type="submit"
            class="w-full rounded-xl bg-emerald-500 px-4 py-3 text-sm font-bold text-slate-950 hover:bg-emerald-400 focus:ring-2 focus:ring-emerald-500/50 focus:ring-offset-2 focus:ring-offset-slate-900 transition active:scale-[0.99]">
            Kirim Tautan Reset
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-400">
        <a href="{{ route('login') }}" class="font-semibold text-emerald-400 hover:text-emerald-300">&larr; Kembali ke halaman masuk</a>
    </p>
@endsection
