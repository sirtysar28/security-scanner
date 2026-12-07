<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

if (! function_exists('app_branding')) {
    /**
     * Branding aplikasi (nama, logo, favicon) — dapat dikustomisasi
     * dari halaman Pengaturan; fallback ke aset bawaan.
     */
    function app_branding(string $key): string
    {
        $map = [
            'app_name' => config('app.name'),
            'app_logo' => asset('images/logo.png'),
            'app_favicon' => asset('images/icon-192.png'),
        ];

        $db = Setting::get($key);
        if ($db && array_key_exists($key, $map) && str_starts_with($key, 'app_')) {
            if (in_array($key, ['app_logo', 'app_favicon'])) {
                return Storage::disk('public')->exists($db) ? Storage::disk('public')->url($db) : $map[$key];
            }

            return $db;
        }

        return $map[$key] ?? '';
    }
}

if (! function_exists('risk_badge')) {
    function risk_badge(?string $level): array
    {
        return match ($level) {
            'safe' => ['label' => 'AMAN', 'class' => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30', 'dot' => 'bg-emerald-400'],
            'low' => ['label' => 'RENDAH', 'class' => 'bg-sky-500/15 text-sky-400 border-sky-500/30', 'dot' => 'bg-sky-400'],
            'medium' => ['label' => 'SEDANG', 'class' => 'bg-amber-500/15 text-amber-400 border-amber-500/30', 'dot' => 'bg-amber-400'],
            'high' => ['label' => 'TINGGI', 'class' => 'bg-orange-500/15 text-orange-400 border-orange-500/30', 'dot' => 'bg-orange-400'],
            'critical' => ['label' => 'KRITIS', 'class' => 'bg-red-500/15 text-red-400 border-red-500/30', 'dot' => 'bg-red-400'],
            default => ['label' => 'BELUM DISCAN', 'class' => 'bg-slate-500/15 text-slate-400 border-slate-500/30', 'dot' => 'bg-slate-400'],
        };
    }
}

if (! function_exists('severity_badge')) {
    function severity_badge(string $severity): array
    {
        return match ($severity) {
            'critical' => ['label' => 'CRITICAL', 'class' => 'bg-red-500/15 text-red-400 border-red-500/30'],
            'high' => ['label' => 'HIGH', 'class' => 'bg-orange-500/15 text-orange-400 border-orange-500/30'],
            'medium' => ['label' => 'MEDIUM', 'class' => 'bg-amber-500/15 text-amber-400 border-amber-500/30'],
            'low' => ['label' => 'LOW', 'class' => 'bg-sky-500/15 text-sky-400 border-sky-500/30'],
            default => ['label' => 'INFO', 'class' => 'bg-slate-500/15 text-slate-400 border-slate-500/30'],
        };
    }
}

if (! function_exists('status_badge')) {
    function status_badge(string $status): array
    {
        return match ($status) {
            'completed' => ['label' => 'Selesai', 'class' => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30'],
            'running' => ['label' => 'Berjalan', 'class' => 'bg-blue-500/15 text-blue-400 border-blue-500/30'],
            'pending' => ['label' => 'Menunggu', 'class' => 'bg-slate-500/15 text-slate-400 border-slate-500/30'],
            'failed' => ['label' => 'Gagal', 'class' => 'bg-red-500/15 text-red-400 border-red-500/30'],
            'clean' => ['label' => 'Bersih', 'class' => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30'],
            'suspicious' => ['label' => 'Mencurigakan', 'class' => 'bg-amber-500/15 text-amber-400 border-amber-500/30'],
            'infected' => ['label' => 'Terdeteksi', 'class' => 'bg-red-500/15 text-red-400 border-red-500/30'],
            'new' => ['label' => 'Baru', 'class' => 'bg-orange-500/15 text-orange-400 border-orange-500/30'],
            'modified' => ['label' => 'Berubah', 'class' => 'bg-orange-500/15 text-orange-400 border-orange-500/30'],
            'removed' => ['label' => 'Hilang', 'class' => 'bg-slate-500/15 text-slate-400 border-slate-500/30'],
            'open' => ['label' => 'Terbuka', 'class' => 'bg-red-500/15 text-red-400 border-red-500/30'],
            'acknowledged' => ['label' => 'Ditinjau', 'class' => 'bg-amber-500/15 text-amber-400 border-amber-500/30'],
            'resolved' => ['label' => 'Selesai', 'class' => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30'],
            'false_positive' => ['label' => 'False Positive', 'class' => 'bg-slate-500/15 text-slate-400 border-slate-500/30'],
            'ok' => ['label' => 'OK', 'class' => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30'],
            'quarantined' => ['label' => 'Dikarantina', 'class' => 'bg-purple-500/15 text-purple-400 border-purple-500/30'],
            'restored' => ['label' => 'Dipulihkan', 'class' => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30'],
            'deleted' => ['label' => 'Dihapus', 'class' => 'bg-red-500/15 text-red-400 border-red-500/30'],
            'active' => ['label' => 'Aktif', 'class' => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30'],
            'paused' => ['label' => 'Jeda', 'class' => 'bg-slate-500/15 text-slate-400 border-slate-500/30'],
            default => ['label' => strtoupper($status), 'class' => 'bg-slate-500/15 text-slate-400 border-slate-500/30'],
        };
    }
}
