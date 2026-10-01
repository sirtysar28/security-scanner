@extends('layouts.app')
@section('title', $website->exists ? 'Edit Website' : 'Tambah Website')

@section('content')
<div class="max-w-3xl">
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ $website->exists ? route('websites.show', $website) : route('websites.index') }}" class="p-2 -ml-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        </a>
        <div>
            <h1 class="text-xl font-bold text-white">{{ $website->exists ? 'Edit Website' : 'Tambah Website Baru' }}</h1>
            <p class="text-sm text-slate-400">{{ $website->exists ? 'Perbarui konfigurasi monitoring '.$website->domain : 'Konfigurasi target scan dan jadwal otomatis' }}</p>
        </div>
    </div>

    <form method="POST" action="{{ $website->exists ? route('websites.update', $website) : route('websites.store') }}"
          class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5 sm:p-7 space-y-6">
        @csrf
        @if($website->exists) @method('PUT') @endif

        {{-- Identitas --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="name" class="block text-sm font-medium text-slate-300 mb-1.5">Nama Website <span class="text-red-400">*</span></label>
                <input id="name" name="name" type="text" required placeholder="Website Utama"
                    class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white placeholder-slate-500 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5"
                    value="{{ old('name', $website->name) }}">
                @error('name')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="domain" class="block text-sm font-medium text-slate-300 mb-1.5">Domain <span class="text-red-400">*</span></label>
                <input id="domain" name="domain" type="text" required placeholder="example.com"
                    class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white placeholder-slate-500 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5"
                    value="{{ old('domain', $website->domain) }}">
                @error('domain')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Target scan --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="scan_path" class="block text-sm font-medium text-slate-300 mb-1.5">Scan Path (lokal)</label>
                <input id="scan_path" name="scan_path" type="text" dir="ltr"
                    placeholder="/home/user/public_html atau ../demo-site"
                    class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white placeholder-slate-500 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5 font-mono text-sm"
                    value="{{ old('scan_path', $website->scan_path) }}">
                <p class="mt-1 text-xs text-slate-500">Direktori file website di server untuk file malware scan &amp; integrity check. Kosongkan bila hanya scan URL.</p>
                @error('scan_path')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="url" class="block text-sm font-medium text-slate-300 mb-1.5">URL Publik</label>
                <input id="url" name="url" type="url" placeholder="https://example.com"
                    class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white placeholder-slate-500 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5"
                    value="{{ old('url', $website->url) }}">
                <p class="mt-1 text-xs text-slate-500">Untuk HTTP / SSL / security header / blacklist scan.</p>
                @error('url')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Jadwal --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="frequency" class="block text-sm font-medium text-slate-300 mb-1.5">Frekuensi Scan Otomatis <span class="text-red-400">*</span></label>
                <select id="frequency" name="frequency" required
                    class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5">
                    @foreach(\App\Models\Website::FREQUENCIES as $value => $label)
                        <option value="{{ $value }}" @selected(old('frequency', $website->frequency ?? 'manual'))>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Dijalankan scheduler setiap 5 menit (cek jatuh tempo).</p>
            </div>
            <div>
                <label for="status" class="block text-sm font-medium text-slate-300 mb-1.5">Status Monitoring</label>
                <select id="status" name="status"
                    class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5">
                    <option value="active" @selected(old('status', $website->status ?? 'active'))>Aktif</option>
                    <option value="paused" @selected(old('status', $website->status))>Jeda</option>
                </select>
            </div>
        </div>

        {{-- Engine --}}
        <div>
            <p class="text-sm font-medium text-slate-300 mb-3">Engine yang Diaktifkan</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @php
                    $engines = [
                        ['enable_file_scan', 'File Malware Scan', 'Pattern matching fungsi berisiko &amp; signature webshell', $website->enable_file_scan ?? true],
                        ['enable_clamav', 'ClamAV', 'Antivirus engine (jika terpasang di server)', $website->enable_clamav ?? true],
                        ['enable_yara', 'YARA Rules', 'Rule engine dari halaman Rule Deteksi', $website->enable_yara ?? true],
                        ['enable_integrity', 'File Integrity', 'Deteksi file berubah / baru / hilang via SHA-256', $website->enable_integrity ?? true],
                        ['enable_url_scan', 'URL / Header / SSL', 'HTTP, DNS, sertifikat, security headers, blacklist', $website->enable_url_scan ?? true],
                    ];
                @endphp
                @foreach($engines as [$field, $label, $desc, $checked])
                    <label class="flex gap-3 rounded-xl border border-slate-800 bg-slate-800/40 p-3.5 cursor-pointer hover:border-emerald-500/40 transition has-[:checked]:border-emerald-500/50">
                        <input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $checked))
                               class="mt-0.5 w-4 h-4 rounded border-slate-600 bg-slate-800 text-emerald-500 focus:ring-emerald-500/40 shrink-0">
                        <span class="min-w-0">
                            <span class="block text-sm font-medium text-white">{{ $label }}</span>
                            <span class="block text-[11px] text-slate-500 mt-0.5 leading-snug">{!! $desc !!}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-3 pt-2">
            <button type="submit"
                class="flex-1 sm:flex-none rounded-xl bg-emerald-500 px-6 py-3 text-sm font-bold text-slate-950 hover:bg-emerald-400 transition">
                {{ $website->exists ? 'Simpan Perubahan' : 'Tambah &amp; Mulai Monitoring' }}
            </button>
            <a href="{{ $website->exists ? route('websites.show', $website) : route('websites.index') }}"
               class="flex-1 sm:flex-none text-center rounded-xl border border-slate-700 px-6 py-3 text-sm font-semibold text-slate-300 hover:bg-slate-800 transition">Batal</a>
        </div>
    </form>
</div>
@endsection
