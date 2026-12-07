@extends('layouts.app')
@section('title', 'Pengaturan')

@section('content')
<h1 class="text-xl font-bold text-white">Pengaturan</h1>
<p class="text-sm text-slate-400 mt-0.5 mb-5">Kustomisasi tampilan aplikasi dan kelola akun Anda</p>

{{-- Tab --}}
<div class="flex gap-1.5 text-sm flex-wrap">
    @php
        $tabs = [
            'appearance' => '🎨 Tampilan & Logo',
            'profile' => '👤 Profil',
            'security' => '🔒 Keamanan Akun',
        ];
    @endphp
    @foreach($tabs as $key => $label)
        <a href="{{ route('settings.index', ['tab' => $key]) }}"
           class="rounded-xl px-4 py-2 font-medium transition {{ $tab === $key ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30' : 'text-slate-400 border border-transparent hover:bg-slate-800' }}">{{ $label }}</a>
    @endforeach
</div>

{{-- ===== Tampilan ===== --}}
@if($tab === 'appearance')
    <div class="mt-5 grid grid-cols-1 lg:grid-cols-2 gap-4">

        <form method="POST" action="{{ route('settings.appearance') }}" enctype="multipart/form-data"
              class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5 sm:p-7 space-y-5">
            @csrf
            <h3 class="font-semibold text-white">Branding Aplikasi</h3>
            <p class="text-xs text-slate-500 -mt-3">Logo &amp; favicon dapat diganti kapan saja; default memakai logo Website Security Scanner.</p>

            <div>
                <label for="app_name" class="block text-sm font-medium text-slate-300 mb-1.5">Nama Aplikasi</label>
                <input id="app_name" name="app_name" type="text" maxlength="60" placeholder="Website Security Scanner"
                    class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white placeholder-slate-500 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5"
                    value="{{ old('app_name', \App\Models\Setting::get('app_name', config('app.name'))) }}">
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="app_footer_url" class="block text-sm font-medium text-slate-300 mb-1.5">Link Domain di Footer PDF</label>
                    <input id="app_footer_url" name="app_footer_url" type="text" maxlength="255" placeholder="https://security-scanner.trijayasolution.com/"
                        class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white placeholder-slate-500 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5"
                        value="{{ old('app_footer_url', trim((string) \App\Models\Setting::get('app_footer_url', '')) ?: 'https://security-scanner.trijayasolution.com/') }}">
                    <p class="mt-1 text-[11px] text-slate-500">Tampil di footer setiap halaman laporan PDF.</p>
                </div>
                <div>
                    <label for="app_powered_by" class="block text-sm font-medium text-slate-300 mb-1.5">Powered By (Footer PDF)</label>
                    <input id="app_powered_by" name="app_powered_by" type="text" maxlength="120" placeholder="Powered by Trijaya Solution"
                        class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white placeholder-slate-500 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5"
                        value="{{ old('app_powered_by', trim((string) \App\Models\Setting::get('app_powered_by', '')) ?: 'Powered by Trijaya Solution') }}">
                    <p class="mt-1 text-[11px] text-slate-500">Ditulis di samping link domain pada footer laporan.</p>
                </div>
            </div>

            <div>
                <p class="block text-sm font-medium text-slate-300 mb-2">Logo Aplikasi</p>
                <div class="flex items-center gap-4">
                    <img src="{{ app_branding('app_logo') }}" alt="Logo saat ini"
                         class="w-16 h-16 rounded-2xl border border-slate-700 bg-slate-800 object-cover">
                    <div class="flex-1 min-w-0">
                        <input type="file" name="logo" accept="image/png,image/jpeg,image/svg+xml,image/webp"
                               class="block w-full text-sm text-slate-400 file:mr-3 file:rounded-xl file:border-0 file:bg-slate-800 file:px-4 file:py-2.5 file:text-slate-200 hover:file:bg-slate-700 file:cursor-pointer cursor-pointer
                                      file:text-xs file:font-semibold
                                      bg-slate-800/50 rounded-xl border border-slate-700 p-1.5">
                        <p class="mt-1.5 text-[11px] text-slate-500">PNG/JPG/SVG/WEBP, maks 2MB. Persegi sangat disarankan.</p>
                        @if(\App\Models\Setting::get('app_logo'))
                            <label class="mt-2 flex items-center gap-2 text-xs text-red-400 cursor-pointer">
                                <input type="checkbox" name="remove_logo" value="1" class="rounded border-slate-600 bg-slate-800 text-red-500 focus:ring-red-500/40"> Kembalikan ke logo default
                            </label>
                        @endif
                    </div>
                </div>
            </div>

            <div>
                <p class="block text-sm font-medium text-slate-300 mb-2">Favicon &amp; Ikon PWA</p>
                <div class="flex items-center gap-4">
                    <img src="{{ app_branding('app_favicon') }}" alt="Favicon saat ini"
                         class="w-12 h-12 rounded-xl border border-slate-700 bg-slate-800 object-cover p-1">
                    <div class="flex-1 min-w-0">
                        <input type="file" name="favicon" accept="image/png,image/x-icon,image/jpeg,image/svg+xml,image/webp"
                               class="block w-full text-sm text-slate-400 file:mr-3 file:rounded-xl file:border-0 file:bg-slate-800 file:px-4 file:py-2.5 file:text-slate-200 hover:file:bg-slate-700 file:cursor-pointer cursor-pointer
                                      file:text-xs file:font-semibold
                                      bg-slate-800/50 rounded-xl border border-slate-700 p-1.5">
                        <p class="mt-1.5 text-[11px] text-slate-500">PNG/ICO/SVG 512×512 untuk hasil PWA terbaik. Catatan: ikon PWA (manifest) menggunakan aset statis agar bisa di-cache.</p>
                        @if(\App\Models\Setting::get('app_favicon'))
                            <label class="mt-2 flex items-center gap-2 text-xs text-red-400 cursor-pointer">
                                <input type="checkbox" name="remove_favicon" value="1" class="rounded border-slate-600 bg-slate-800 text-red-500 focus:ring-red-500/40"> Kembalikan ke favicon default
                            </label>
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <div class="flex-1">
                    <label for="pwa_theme_color" class="block text-sm font-medium text-slate-300 mb-1.5">Warna Tema PWA</label>
                    <input id="pwa_theme_color" name="pwa_theme_color" type="color"
                        class="h-11 w-20 rounded-xl border border-slate-700 bg-slate-800/70 cursor-pointer p-1"
                        value="{{ old('pwa_theme_color', \App\Models\Setting::get('pwa_theme_color', '#0b1220')) }}">
                </div>
            </div>

            <button type="submit" class="rounded-xl bg-emerald-500 px-6 py-3 text-sm font-bold text-slate-950 hover:bg-emerald-400 transition">Simpan Tampilan</button>
        </form>

        <div class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5 sm:p-7">
            <h3 class="font-semibold text-white mb-4">Pratinjau</h3>
            <div class="rounded-2xl border border-slate-800 bg-slate-950 p-5 flex items-center gap-3">
                <img src="{{ app_branding('app_logo') }}" class="w-11 h-11 rounded-xl object-cover border border-slate-700" alt="">
                <div>
                    <p class="text-sm font-bold text-white">{{ \App\Models\Setting::get('app_name', config('app.name')) }}</p>
                    <p class="text-[10px] text-emerald-400 font-mono">SECURITY CENTER</p>
                </div>
            </div>
            <div class="mt-4 rounded-2xl border border-slate-800 bg-slate-950 p-5 flex items-center justify-center gap-4">
                <img src="{{ app_branding('app_favicon') }}" class="w-10 h-10 rounded-lg object-cover" alt="">
                <span class="text-slate-600">|</span>
                <div class="flex items-center gap-2 rounded-full bg-slate-800 px-4 py-2">
                    <img src="{{ app_branding('app_favicon') }}" class="w-5 h-5 rounded object-cover" alt="">
                    <span class="text-xs text-slate-300">Tab browser</span>
                </div>
            </div>
            <p class="mt-4 text-xs text-slate-500">Logo tampil di sidebar, halaman login, dan PWA. Favicon tampil di tab browser &amp; homescreen mobile.</p>
        </div>
    </div>

{{-- ===== Profil ===== --}}
@elseif($tab === 'profile')
    <form method="POST" action="{{ route('settings.profile') }}" class="mt-5 max-w-xl rounded-2xl border border-slate-800 bg-slate-900/60 p-5 sm:p-7 space-y-5">
        @csrf
        <h3 class="font-semibold text-white">Profil Saya</h3>
        <div>
            <label for="name" class="block text-sm font-medium text-slate-300 mb-1.5">Nama</label>
            <input id="name" name="name" type="text" required
                class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5"
                value="{{ old('name', $user->name) }}">
            @error('name')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="email" class="block text-sm font-medium text-slate-300 mb-1.5">Email</label>
            <input id="email" name="email" type="email" required
                class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5"
                value="{{ old('email', $user->email) }}">
            @error('email')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="rounded-xl bg-emerald-500 px-6 py-3 text-sm font-bold text-slate-950 hover:bg-emerald-400 transition">Simpan Profil</button>
    </form>

{{-- ===== Keamanan akun ===== --}}
@else
    <form method="POST" action="{{ route('settings.password') }}" class="mt-5 max-w-xl rounded-2xl border border-slate-800 bg-slate-900/60 p-5 sm:p-7 space-y-5">
        @csrf
        <h3 class="font-semibold text-white">Ganti Password</h3>
        <div>
            <label for="current" class="block text-sm font-medium text-slate-300 mb-1.5">Password Saat Ini</label>
            @include('partials.password-toggle', ['id' => 'current', 'name' => 'current_password'])
            @error('current_password')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="new-password" class="block text-sm font-medium text-slate-300 mb-1.5">Password Baru</label>
            @include('partials.password-toggle', ['id' => 'new-password', 'name' => 'password', 'autocomplete' => 'new-password'])
            @error('password')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="confirm-password" class="block text-sm font-medium text-slate-300 mb-1.5">Konfirmasi Password Baru</label>
            @include('partials.password-toggle', ['id' => 'confirm-password', 'name' => 'password_confirmation', 'autocomplete' => 'new-password'])
        </div>
        <button type="submit" class="rounded-xl bg-emerald-500 px-6 py-3 text-sm font-bold text-slate-950 hover:bg-emerald-400 transition">Ubah Password</button>
    </form>
@endif
@endsection
