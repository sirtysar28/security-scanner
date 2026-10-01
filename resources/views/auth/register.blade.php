@extends('layouts.guest')

@section('content')
    <h2 class="text-lg font-bold text-white mb-1">Buat Akun Baru</h2>
    <p class="text-sm text-slate-400 mb-6">Mulai memonitor keamanan website Anda.</p>

    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        <div>
            <label for="name" class="block text-sm font-medium text-slate-300 mb-1.5">Nama Lengkap <span class="text-red-400">*</span></label>
            <input id="name" name="name" type="text" required autofocus autocomplete="name" placeholder="Nama Anda"
                class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white placeholder-slate-500 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5"
                value="{{ old('name') }}">
            @error('name') <p class="mt-1.5 text-sm text-red-400">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-slate-300 mb-1.5">Email <span class="text-red-400">*</span></label>
            <input id="email" name="email" type="email" required autocomplete="username" placeholder="nama@perusahaan.com"
                class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white placeholder-slate-500 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5"
                value="{{ old('email') }}">
            @error('email') <p class="mt-1.5 text-sm text-red-400">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password-field" class="block text-sm font-medium text-slate-300 mb-1.5">Password <span class="text-red-400">*</span></label>
            @include('partials.password-toggle', ['id' => 'password-field'])
            <p class="mt-1.5 text-xs text-slate-500">Minimal 8 karakter.</p>
            @error('password') <p class="mt-1.5 text-sm text-red-400">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password-confirm" class="block text-sm font-medium text-slate-300 mb-1.5">Konfirmasi Password <span class="text-red-400">*</span></label>
            @include('partials.password-toggle', ['id' => 'password-confirm', 'name' => 'password_confirmation', 'autocomplete' => 'new-password'])
            @error('password_confirmation') <p class="mt-1.5 text-sm text-red-400">{{ $message }}</p> @enderror
        </div>

        @include('partials.captcha')

        <button type="submit"
            class="w-full rounded-xl bg-emerald-500 px-4 py-3 text-sm font-bold text-slate-950 hover:bg-emerald-400 focus:ring-2 focus:ring-emerald-500/50 focus:ring-offset-2 focus:ring-offset-slate-900 transition active:scale-[0.99]">
            Daftar Sekarang
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-400">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-emerald-400 hover:text-emerald-300">Masuk</a>
    </p>
@endsection
