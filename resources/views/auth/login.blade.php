@extends('layouts.guest')

@section('content')
    <h2 class="text-lg font-bold text-white mb-1">Masuk ke Akun</h2>
    <p class="text-sm text-slate-400 mb-6">Pantau keamanan website Anda dari satu tempat.</p>

    <form method="POST" action="{{ route('login') }}" class="space-y-5" autocomplete="on">
        @csrf

        {{-- Email --}}
        <div>
            <label for="email" class="block text-sm font-medium text-slate-300 mb-1.5">Email <span class="text-red-400">*</span></label>
            <input id="email" name="email" type="email" required autofocus autocomplete="username"
                placeholder="nama@perusahaan.com"
                class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white placeholder-slate-500 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5"
                value="{{ old('email') }}">
            @error('email') <p class="mt-1.5 text-sm text-red-400">{{ $message }}</p> @enderror
        </div>

        {{-- Password + intip --}}
        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="password-field" class="block text-sm font-medium text-slate-300">Password <span class="text-red-400">*</span></label>
                <a href="{{ route('password.request') }}" class="text-xs font-medium text-emerald-400 hover:text-emerald-300">
                    Lupa password?
                </a>
            </div>
            @include('partials.password-toggle', ['id' => 'password-field'])
            @error('password') <p class="mt-1.5 text-sm text-red-400">{{ $message }}</p> @enderror
        </div>

        {{-- Ingat saya --}}
        <label class="flex items-center gap-2.5 text-sm text-slate-400 cursor-pointer select-none">
            <input type="checkbox" name="remember" class="rounded border-slate-600 bg-slate-800 text-emerald-500 focus:ring-emerald-500/40 w-4 h-4">
            Ingat saya di perangkat ini
        </label>

        {{-- Captcha --}}
        @include('partials.captcha')

        <button type="submit"
            class="w-full rounded-xl bg-emerald-500 px-4 py-3 text-sm font-bold text-slate-950 hover:bg-emerald-400 focus:ring-2 focus:ring-emerald-500/50 focus:ring-offset-2 focus:ring-offset-slate-900 transition active:scale-[0.99]">
            Masuk &amp; Amankan
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-400">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-semibold text-emerald-400 hover:text-emerald-300">Daftar gratis</a>
    </p>
@endsection
