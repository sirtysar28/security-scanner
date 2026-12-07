<?php

namespace App\Services;

use App\Models\QuarantinedFile;
use App\Models\SecurityEvent;
use App\Models\Threat;
use App\Models\User;
use App\Models\Website;
use Illuminate\Support\Facades\Log;

/**
 * QuarantineService — memindahkan file berbahaya keluar dari webroot
 * ke area karantina (storage/app/quarantine) TANPA menghapusnya.
 *
 * Workflow: detect → review → quarantine → action (restore / delete permanen).
 * Aplikasi tidak pernah menghapus file otomatis; penghapusan permanen
 * selalu merupakan keputusan manual operator/admin.
 */
class QuarantineService
{
    public function quarantine(Website $website, string $relativePath, ?Threat $threat = null, ?User $actor = null, ?string $note = null): QuarantinedFile
    {
        // Idempoten: file yang sudah dikarantina tidak diproses ulang
        $existing = QuarantinedFile::where('website_id', $website->id)
            ->where('original_path', $relativePath)
            ->where('status', 'quarantined')
            ->first();
        if ($existing) {
            return $existing;
        }

        $absolute = $this->resolveTarget($website, $relativePath);
        if (! $absolute || ! is_file($absolute)) {
            throw new \RuntimeException("File '{$relativePath}' tidak ditemukan di scan path website ini.");
        }

        $hash = hash_file('sha256', $absolute) ?: null;
        $size = (int) filesize($absolute);

        $dir = $this->quarantineDir($website);
        $quarantinePath = $dir.DIRECTORY_SEPARATOR.date('Ymd-His').'-'.bin2hex(random_bytes(5)).'.quar';

        if (! @rename($absolute, $quarantinePath)) {
            // fallback copy+delete (mis. partisi berbeda)
            if (! @copy($absolute, $quarantinePath)) {
                throw new \RuntimeException("Gagal memindahkan file '{$relativePath}' ke area karantina.");
            }
            @unlink($absolute);
        }
        @chmod($quarantinePath, 0600); // hanya readable oleh pemilik proses, tidak bisa diakses web

        $item = QuarantinedFile::create([
            'website_id' => $website->id,
            'threat_id' => $threat?->id,
            'user_id' => $actor?->id,
            'original_path' => $relativePath,
            'quarantine_path' => $quarantinePath,
            'file_hash' => $hash,
            'file_size' => $size,
            'severity' => $threat?->severity ?? 'medium',
            'reason' => $threat ? ($threat->threat_type.($threat->signature ? ' ('.$threat->signature.')' : '')) : 'Manual',
            'note' => $note,
            'status' => 'quarantined',
            'quarantined_at' => now(),
        ]);

        $this->logEvent($website, 'file_quarantined', $threat?->severity ?? 'high',
            "File dikarantina: {$relativePath} ({$website->domain})",
            "File berbahaya dipindahkan dari webroot ke area karantina. Alasan: {$item->reason}. File TIDAK dihapus — dapat dipulihkan kembali."
        );

        return $item;
    }

    public function restore(QuarantinedFile $item, ?User $actor = null): QuarantinedFile
    {
        if ($item->status !== 'quarantined') {
            throw new \RuntimeException('Hanya file berstatus "dikarantina" yang dapat dipulihkan.');
        }

        $website = $item->website;
        if (! $website || ! $website->scan_path) {
            throw new \RuntimeException('Scan path website tidak ditemukan — restore tidak dapat dilakukan.');
        }

        if (! is_file($item->quarantine_path)) {
            throw new \RuntimeException('File karantina tidak ada di penyimpanan (mungkin sudah dipindahkan manual).');
        }

        $target = $this->resolveTarget($website, $item->original_path);
        if (! $target) {
            throw new \RuntimeException('Path tujuan restore tidak valid.');
        }
        if (is_file($target)) {
            throw new \RuntimeException('File sudah ada di lokasi asal. Restore dibatalkan agar tidak menimpa file lain.');
        }

        $dir = dirname($target);
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new \RuntimeException('Gagal membuat direktori tujuan restore.');
        }

        if (! @rename($item->quarantine_path, $target)) {
            if (! @copy($item->quarantine_path, $target)) {
                throw new \RuntimeException('Gagal memindahkan file kembali ke lokasi asal.');
            }
            @unlink($item->quarantine_path);
        }
        @chmod($target, 0644);

        $item->update([
            'status' => 'restored',
            'restored_at' => now(),
            'user_id' => $item->user_id ?? $actor?->id,
        ]);

        $this->logEvent($website, 'file_restored', 'medium',
            "File dipulihkan: {$item->original_path} ({$website->domain})",
            "File dikembalikan ke lokasi asalnya dari area karantina oleh {$this->actorLabel($actor)}."
        );

        return $item;
    }

    public function deleteForever(QuarantinedFile $item, ?User $actor = null): QuarantinedFile
    {
        if ($item->status !== 'quarantined') {
            throw new \RuntimeException('Hanya file berstatus "dikarantina" yang dapat dihapus permanen.');
        }

        if (is_file($item->quarantine_path) && ! @unlink($item->quarantine_path)) {
            throw new \RuntimeException('Gagal menghapus file dari area karantina.');
        }

        $item->update([
            'status' => 'deleted',
            'deleted_at' => now(),
        ]);

        $this->logEvent($item->website, 'file_deleted', 'high',
            "File dihapus permanen: {$item->original_path} ({$item->website?->domain})",
            "File dihapus secara permanen dari area karantina oleh {$this->actorLabel($actor)}. Hash: {$item->file_hash}"
        );

        return $item;
    }

    /**
     * Resolve path absolut dari path relatif website — dengan proteksi
     * path traversal (../) agar keluar dari scan_path selalu ditolak.
     */
    public function resolveTarget(Website $website, string $relative): ?string
    {
        $root = realpath($website->scan_path);
        if (! $root) {
            return null;
        }

        $parts = explode('/', str_replace('\\', '/', ltrim($relative, '/\\')));
        $stack = [];
        foreach ($parts as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                if ($stack === []) {
                    return null; // mencoba keluar dari root
                }
                array_pop($stack);

                continue;
            }
            $stack[] = $part;
        }

        if ($stack === []) {
            return null;
        }

        return $root.DIRECTORY_SEPARATOR.implode(DIRECTORY_SEPARATOR, $stack);
    }

    protected function quarantineDir(Website $website): string
    {
        $dir = storage_path('app/quarantine/'.$website->id);
        if (! is_dir($dir) && ! @mkdir($dir, 0770, true) && ! is_dir($dir)) {
            throw new \RuntimeException('Gagal menyiapkan direktori karantina.');
        }

        return $dir;
    }

    protected function logEvent(?Website $website, string $type, string $severity, string $title, string $description): void
    {
        try {
            SecurityEvent::create([
                'website_id' => $website?->id,
                'event_type' => $type,
                'severity' => $severity,
                'title' => $title,
                'description' => $description,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Gagal mencatat event karantina: '.$e->getMessage());
        }
    }

    protected function actorLabel(?User $actor): string
    {
        return $actor ? "{$actor->name} (#{$actor->id})" : 'sistem';
    }
}
