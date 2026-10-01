@extends('layouts.guest')

@section('content')
    <h2 class="text-lg font-bold text-white mb-1">Reset Password</h2>
    <p class="text-sm text-slate-400 mb-6">Buat password baru untuk akun <span class="text-slate-200 font-medium">{{ $email }}</span>.</p>

    <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="block text-sm font-medium text-slate-300 mb-1.5">Email <span class="text-red-400">*</span></label>
            <input id="email" name="email" type="email" required autocomplete="username"
                class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5"
                value="{{ old('email', $email) }}">
            @error('email') <p class="mt-1.5 text-sm text-red-400">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password-field" class="block text-sm font-medium text-slate-300 mb-1.5">Password Baru <span class="text-red-400">*</span></label>
            @include('partials.password-toggle', ['id' => 'password-field'])
            @error('password') <p class="mt-1.5 text-sm text-red-400">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password-confirm" class="block text-sm font-medium text-slate-300 mb-1.5">Konfirmasi Password Baru <span class="text-red-400">*</span></label>
            @include('partials.password-toggle', ['id' => 'password-confirm', 'name' => 'password_confirmation', 'autocomplete' => 'new-password'])
        </div>

        @include('partials.captcha')

        <button type="submit"
            class="w-full rounded-xl bg-emerald-500 px-4 py-3 text-sm font-bold text-slate-950 hover:bg-emerald-400 focus:ring-2 focus:ring-emerald-500/50 focus:ring-offset-2 focus:ring-offset-slate-900 transition active:scale-[0.99]">
            Simpan Password Baru
        </button>
    </form>
@endsection
