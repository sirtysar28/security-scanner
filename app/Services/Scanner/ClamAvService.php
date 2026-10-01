<?php

namespace App\Services\Scanner;

use Illuminate\Support\Facades\Process;

/**
 * Bridge ke ClamAV antivirus engine (clamscan / clamdscan).
 * Biner dideteksi otomatis; jika tidak tersedia, engine dilewati (skipped).
 */
class ClamAvService
{
    public ?string $binary = null;
    public string $mode = 'clamscan';

    public function __construct()
    {
        $this->binary = cache()->remember('wss.bin.clamav', 600, function () {
            foreach (['clamdscan', 'clamscan'] as $bin) {
                $path = trim((string) Process::run("command -v {$bin} 2>/dev/null")->output());
                if ($path !== '') {
                    return $path;
                }
            }

            return null;
        });

        if (str_ends_with((string) $this->binary, 'clamdscan')) {
            $this->mode = 'clamdscan';
        }
    }

    public function available(): bool
    {
        return $this->binary !== null;
    }

    public function version(): ?string
    {
        if (! $this->available()) {
            return null;
        }
        $out = Process::timeout(20)->run($this->binary.' --version')->output();

        return trim(explode("\n", $out)[0]) ?: null;
    }

    /**
     * Scan satu file. Return: null = engine tidak tersedia,
     * string kosong = clean, string = signature ClamAV yang cocok.
     */
    public function scanFile(string $path): ?string
    {
        if (! $this->available() || ! is_file($path)) {
            return null;
        }

        $result = Process::timeout(60)->run([$this->binary, '--no-summary', '--infected', $path]);
        $output = $result->output().$result->errorOutput();

        // Format clamscan: "/path: SIGNATURE FOUND"
        if (preg_match('/^[^:]+:\s+(.+?)\s+FOUND/m', $output, $m)) {
            return $m[1];
        }

        return '';
    }
}
