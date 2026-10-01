@extends('layouts.app')
@section('title', $rule->exists ? 'Edit Rule' : 'Rule Baru')

@section('content')
<div class="max-w-2xl">
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('rules.index') }}" class="p-2 -ml-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        </a>
        <h1 class="text-xl font-bold text-white">{{ $rule->exists ? 'Edit Rule: '.$rule->name : 'Buat Rule Deteksi Baru' }}</h1>
    </div>

    <form method="POST" action="{{ $rule->exists ? route('rules.update', $rule) : route('rules.store') }}"
          class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5 sm:p-7 space-y-5">
        @csrf
        @if($rule->exists) @method('PUT') @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="name" class="block text-sm font-medium text-slate-300 mb-1.5">Nama Rule <span class="text-red-400">*</span></label>
                <input id="name" name="name" type="text" required placeholder="Webshell WSO"
                    class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white placeholder-slate-500 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5"
                    value="{{ old('name', $rule->name) }}">
                @error('name')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="category" class="block text-sm font-medium text-slate-300 mb-1.5">Kategori <span class="text-red-400">*</span></label>
                <select id="category" name="category"
                    class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5">
                    @foreach(\App\Models\DetectionRule::CATEGORIES as $value => $label)
                        <option value="{{ $value }}" @selected(old('category', $rule->category ?? 'webshell'))>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label for="patterns" class="block text-sm font-medium text-slate-300 mb-1.5">Patterns (regex, satu per baris) <span class="text-red-400">*</span></label>
            <textarea id="patterns" name="patterns" rows="5" required
                placeholder="/\$auth_pass=&quot;(.+)&quot;/i&#10;/WSO/&quot;"
                class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white placeholder-slate-600 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-3 font-mono text-sm"
                >{{ old('patterns', $rule->patterns) }}</textarea>
            <p class="mt-1 text-xs text-slate-500">Semua pattern harus cocok dalam satu file agar rule terpicu (logika AND, seperti YARA multi-string).</p>
            @error('patterns')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="severity" class="block text-sm font-medium text-slate-300 mb-1.5">Severity <span class="text-red-400">*</span></label>
                <select id="severity" name="severity"
                    class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5">
                    @foreach(\App\Models\Threat::SEVERITIES as $sev)
                        <option value="{{ $sev }}" @selected(old('severity', $rule->severity ?? 'medium'))>{{ strtoupper($sev) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="file_types" class="block text-sm font-medium text-slate-300 mb-1.5">Tipe File</label>
                <input id="file_types" name="file_types" type="text" placeholder=".php,.phtml,.inc,.js,.html"
                    class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white placeholder-slate-500 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5 font-mono text-sm"
                    value="{{ old('file_types', $rule->file_types ?? '.php,.phtml,.inc,.js,.html') }}">
            </div>
        </div>

        <div>
            <label for="description" class="block text-sm font-medium text-slate-300 mb-1.5">Deskripsi</label>
            <textarea id="description" name="description" rows="2"
                class="w-full rounded-xl border border-slate-700 bg-slate-800/70 text-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/40 outline-none px-4 py-2.5"
                >{{ old('description', $rule->description) }}</textarea>
        </div>

        <div class="flex flex-col sm:flex-row gap-3 pt-1">
            <button type="submit" class="rounded-xl bg-emerald-500 px-6 py-3 text-sm font-bold text-slate-950 hover:bg-emerald-400 transition">
                {{ $rule->exists ? 'Simpan Perubahan' : 'Buat Rule' }}
            </button>
            <a href="{{ route('rules.index') }}" class="text-center rounded-xl border border-slate-700 px-6 py-3 text-sm font-semibold text-slate-300 hover:bg-slate-800 transition">Batal</a>
        </div>
    </form>
</div>
@endsection
