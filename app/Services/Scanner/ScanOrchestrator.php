<?php

namespace App\Services\Scanner;

use App\Models\FileIntegrity;
use App\Models\Scan;
use App\Models\ScanFile;
use App\Models\SecurityEvent;
use App\Models\Threat;
use App\Models\Website;
use App\Notifications\ThreatsFound;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Scan Engine Orchestrator — pipeline lengkap:
 * File Discovery → Pattern/Custom Rules → ClamAV → YARA → Hash Comparison
 * → URL/Header/SSL Scan → Risk Analyzer → Report + Notification.
 */
class ScanOrchestrator
{
    protected PatternScanner $patterns;
    protected ClamAvService $clamav;
    protected YaraService $yara;
    protected UrlScanner $urlScanner;

    public function __construct(
        ?PatternScanner $patterns = null,
        ?ClamAvService $clamav = null,
        ?YaraService $yara = null,
        ?UrlScanner $urlScanner = null
    ) {
        $this->patterns = $patterns ?? new PatternScanner;
        $this->clamav = $clamav ?? new ClamAvService;
        $this->yara = $yara ?? new YaraService;
        $this->urlScanner = $urlScanner ?? new UrlScanner;
    }

    public function run(Website $website, string $scanType = 'full', string $trigger = 'manual'): Scan
    {
        $scan = Scan::create([
            'code' => Scan::generateCode(),
            'website_id' => $website->id,
            'scan_type' => $scanType,
            'status' => 'running',
            'trigger' => $trigger,
            'started_at' => now(),
        ]);

        try {
            $threats = [];
            $engines = [];

            // ---- ENGINE: Pattern / Custom Rules (selalu jalan) ----
            $engines['pattern'] = ['status' => 'ok', 'detail' => 'Custom rule engine aktif'];

            // ---- ENGINE: ClamAV ----
            $useClam = ($website->enable_clamav !== false) && $scanType !== 'url';
            $engines['clamav'] = $useClam
                ? ($this->clamav->available()
                    ? ['status' => 'ok', 'detail' => $this->clamav->version()]
                    : ['status' => 'skipped', 'detail' => 'clamscan/clamdscan tidak ditemukan di server'])
                : ['status' => 'disabled', 'detail' => 'Dinonaktifkan'];

            // ---- ENGINE: YARA ----
            $useYara = ($website->enable_yara !== false) && $scanType !== 'url';
            $yaraRulesPath = null;
            if ($useYara) {
                if ($this->yara->available()) {
                    $yaraRulesPath = $this->yara->compileRules();
                    $engines['yara'] = $yaraRulesPath
                        ? ['status' => 'ok', 'detail' => $this->yara->version()]
                        : ['status' => 'skipped', 'detail' => 'Tidak ada rule aktif'];
                } else {
                    $engines['yara'] = ['status' => 'skipped', 'detail' => 'binary yara tidak ditemukan di server'];
                }
            } else {
                $engines['yara'] = ['status' => 'disabled', 'detail' => 'Dinonaktifkan'];
            }

            $fileCount = 0;
            $integritySummary = ['modified' => 0, 'new' => 0, 'removed' => 0, 'ok' => 0];

            // ================= FILE SCAN LAYER =================
            if ($scanType !== 'url' && $website->scan_path) {
                $result = $this->scanFiles($website, $scan, $integritySummary, $threats, $yaraRulesPath);
                $fileCount = $result['fileCount'];
                $integritySummary = $result['integritySummary'];
            } elseif ($scanType !== 'url') {
                $engines['pattern']['detail'] .= ' — scan path belum diatur, hanya URL scan';
            }

            // ================= URL SCAN LAYER =================
            $urlResult = null;
            if (($website->enable_url_scan !== false) && $website->url && $scanType !== 'file') {
                $urlResult = $this->urlScanner->scan($website->url);
                $engines['url'] = ['status' => 'ok', 'detail' => 'HTTP/DNS/SSL/Headers'];

                if (! $urlResult['reachable']) {
                    $threats[] = [
                        'engine' => 'url', 'threat_type' => 'Website Unreachable',
                        'severity' => 'medium', 'signature' => 'unreachable',
                        'description' => 'Website tidak dapat diakses: '.implode('; ', $urlResult['errors']),
                    ];
                }
                if (($urlResult['ssl']['valid'] ?? true) === false) {
                    $threats[] = [
                        'engine' => 'ssl', 'threat_type' => 'SSL Problem',
                        'severity' => ($urlResult['ssl']['days_left'] ?? 0) < 0 ? 'high' : 'medium',
                        'signature' => 'invalid_cert',
                        'description' => 'Masalah sertifikat SSL: '.$urlResult['ssl']['reason'],
                    ];
                }
                foreach ($urlResult['headers'] as $key => $h) {
                    if (empty($h['present'])) {
                        $threats[] = [
                            'engine' => 'header', 'threat_type' => 'Missing Security Header',
                            'severity' => 'low', 'signature' => $h['label'],
                            'description' => $h['label'].' tidak ditemukan. '.$h['fix'],
                        ];
                    }
                }
                if ($urlResult['blacklisted'] === true) {
                    $threats[] = [
                        'engine' => 'blacklist', 'threat_type' => 'Blacklisted',
                        'severity' => 'critical', 'signature' => 'google-safebrowsing',
                        'description' => 'URL terdaftar di Google Safe Browsing blacklist!',
                    ];
                }
            } else {
                $engines['url'] = ['status' => 'disabled', 'detail' => 'URL publik belum diatur'];
            }

            // ================= RISK ANALYZER =================
            $risk = RiskAnalyzer::analyze($threats, $integritySummary, $urlResult);

            // ================= PERSIST =================
            $fileIdByPath = $scan->files()->pluck('id', 'file_path');
            foreach ($threats as $t) {
                $t['scan_id'] = $scan->id;
                $t['scan_file_id'] = isset($t['file_path']) ? ($fileIdByPath[$t['file_path']] ?? null) : null;
                $t['website_id'] = (string) $website->id;
                Threat::create($t);
            }

            $summary = [
                'breakdown' => $risk['breakdown'],
                'integrity' => $integritySummary,
                'counts' => array_count_values(array_column($threats, 'severity')),
                'url' => $urlResult,
                'file_scan' => $scanType !== 'url' && $website->scan_path ? true : false,
            ];

            $scan->update([
                'status' => 'completed',
                'score' => $risk['score'],
                'risk_level' => $risk['risk_level'],
                'summary' => $summary,
                'engines' => $engines,
                'files_scanned' => $fileCount,
                'threats_found' => count($threats),
                'completed_at' => now(),
            ]);

            $website->update([
                'score' => $risk['score'],
                'risk_level' => $risk['risk_level'],
                'last_scan_at' => now(),
            ]);

            // ================= SECURITY EVENTS + NOTIFICATION =================
            if ($threats !== []) {
                SecurityEvent::create([
                    'website_id' => $website->id,
                    'scan_id' => $scan->id,
                    'event_type' => 'threats_found',
                    'severity' => $this->maxSeverity($threats),
                    'title' => count($threats).' ancaman ditemukan pada '.$website->domain,
                    'description' => 'Hasil scan '.$scan->code.' — skor keamanan: '.$risk['score'].'/100 ('.strtoupper($risk['risk_level']).')',
                ]);

                $recipients = [];
                if ($website->user) {
                    $recipients[] = $website->user;
                }
                if ($email = config('scanner.notify_email')) {
                    $recipients[] = Notification::route('mail', $email);
                }
                foreach ($recipients as $recipient) {
                    try {
                        $recipient->notify(new ThreatsFound($scan, $website, count($threats)));
                    } catch (\Throwable $e) {
                        Log::warning('Gagal kirim notifikasi: '.$e->getMessage());
                    }
                }
            } else {
                SecurityEvent::create([
                    'website_id' => $website->id,
                    'scan_id' => $scan->id,
                    'event_type' => 'scan_completed',
                    'severity' => 'info',
                    'title' => 'Scan selesai — '.$website->domain.' bersih',
                    'description' => 'Tidak ada ancaman ditemukan. Skor: '.$risk['score'].'/100',
                ]);
            }

            if ($yaraRulesPath) {
                $this->yara->cleanup();
            }

            return $scan;
        } catch (\Throwable $e) {
            $scan->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);
            SecurityEvent::create([
                'website_id' => $website->id,
                'scan_id' => $scan->id,
                'event_type' => 'scan_failed',
                'severity' => 'high',
                'title' => 'Scan gagal: '.$website->domain,
                'description' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    protected function scanFiles(Website $website, Scan $scan, array &$integritySummary, array &$threats, ?string $yaraRulesPath): array
    {
        $root = realpath($website->scan_path);
        if (! $root || ! is_dir($root)) {
            throw new \RuntimeException('Scan path tidak ditemukan: '.$website->scan_path);
        }

        $useIntegrity = $website->enable_integrity !== false;

        $fileCount = 0;
        $useClam = ($website->enable_clamav !== false) && $this->clamav->available();

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        $currentHashes = [];

        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }
            $ext = strtolower(pathinfo($file->getPathname(), PATHINFO_EXTENSION));
            $basename = strtolower($file->getBasename());
            $isScanExt = in_array($ext, PatternScanner::SCAN_EXTENSIONS)
                || $basename === '.htaccess' || $basename === '.htpasswd';
            if (! $isScanExt) {
                continue;
            }
            // batasi ukuran file teks yang dibaca utk pattern (10MB)
            if ($file->getSize() > 10 * 1024 * 1024) {
                continue;
            }

            $relative = ltrim(str_replace($root, '', $file->getPathname()), '/');
            $hash = hash_file('sha256', $file->getPathname());
            $currentHashes[$relative] = $hash;
            $fileCount++;

            $fileStatus = 'clean';
            $fileRisk = 0;

            // ---- Custom pattern engine ----
            $content = (string) file_get_contents($file->getPathname());
            $res = $this->patterns->scanFileContent($relative, $content);
            if ($res['risk'] > 0) {
                foreach ($res['threats'] as $t) {
                    $threats[] = $t;
                }
                $fileRisk = $res['risk'];
                $fileStatus = $res['risk'] >= 50 ? 'infected' : 'suspicious';
            }

            // ---- ClamAV ----
            if ($useClam) {
                $signature = $this->clamav->scanFile($file->getPathname());
                if (is_string($signature) && $signature !== '') {
                    $threats[] = [
                        'engine' => 'clamav', 'threat_type' => 'Malware (ClamAV)',
                        'severity' => 'critical', 'signature' => $signature,
                        'description' => 'ClamAV mendeteksi malware: '.$signature,
                        'file_path' => $relative, 'line' => null, 'match_snippet' => null,
                    ];
                    $fileStatus = 'infected';
                    $fileRisk = 100;
                }
            }

            // ---- YARA ----
            if ($yaraRulesPath) {
                $matches = $this->yara->scanFile($file->getPathname(), $yaraRulesPath);
                if (! empty($matches)) {
                    foreach (array_keys($matches) as $ruleName) {
                        $threats[] = [
                            'engine' => 'yara', 'threat_type' => 'YARA Rule Match: '.$ruleName,
                            'severity' => 'high', 'signature' => $ruleName,
                            'description' => 'Rule YARA '.$ruleName.' cocok pada file ini.',
                            'file_path' => $relative, 'line' => null, 'match_snippet' => null,
                        ];
                    }
                    $fileStatus = 'infected';
                }
            }

            // ---- File Integrity ----
            if ($useIntegrity) {
                $baseline = FileIntegrity::where('website_id', $website->id)
                    ->where('file_path', $relative)->first();

                if (! $baseline) {
                    $integritySummary['new']++;
                    if ($fileStatus === 'clean' && $res['is_php']) {
                        $fileStatus = 'new';
                    }
                    FileIntegrity::create([
                        'website_id' => $website->id, 'file_path' => $relative,
                        'hash' => $hash, 'file_size' => $file->getSize(),
                        'status' => 'new', 'last_seen_at' => now(),
                    ]);
                } elseif ($baseline->hash !== $hash) {
                    $integritySummary['modified']++;
                    if ($fileStatus === 'clean') {
                        $fileStatus = 'modified';
                    }
                    $threats[] = [
                        'engine' => 'integrity', 'threat_type' => 'File Modified',
                        'severity' => 'medium', 'signature' => 'hash_changed',
                        'description' => 'File berubah sejak scan terakhir (SHA256 tidak cocok).',
                        'file_path' => $relative, 'line' => null,
                        'match_snippet' => 'Lama: '.substr($baseline->hash, 0, 16).'… Baru: '.substr($hash, 0, 16).'…',
                    ];
                    $baseline->update(['hash' => $hash, 'file_size' => $file->getSize(), 'status' => 'modified', 'last_seen_at' => now()]);
                } else {
                    $integritySummary['ok']++;
                    $baseline->update(['status' => 'ok', 'last_seen_at' => now()]);
                }
            }

            ScanFile::create([
                'scan_id' => $scan->id,
                'file_path' => $relative,
                'file_hash' => $hash,
                'file_size' => $file->getSize(),
                'status' => $fileStatus,
                'risk_score' => min(100, $fileRisk),
            ]);

            if ($fileCount >= 20000) {
                break; // safety limit
            }
        }

        // File yang hilang
        if ($useIntegrity) {
            $missing = FileIntegrity::where('website_id', $website->id)
                ->whereNotIn('file_path', array_keys($currentHashes))->get();
            foreach ($missing as $m) {
                $integritySummary['removed']++;
                $m->update(['status' => 'removed']);
                $threats[] = [
                    'engine' => 'integrity', 'threat_type' => 'File Removed',
                    'severity' => 'low', 'signature' => 'file_missing',
                    'description' => 'File tidak ditemukan lagi di server.',
                    'file_path' => $m->file_path, 'line' => null, 'match_snippet' => null,
                ];
            }
        }

        return ['fileCount' => $fileCount, 'integritySummary' => $integritySummary];
    }

    protected function maxSeverity(array $threats): string
    {
        $order = ['info' => 0, 'low' => 1, 'medium' => 2, 'high' => 3, 'critical' => 4];
        $max = 'info';
        foreach ($threats as $t) {
            if (($order[$t['severity'] ?? 'info'] ?? 0) > ($order[$max] ?? 0)) {
                $max = $t['severity'];
            }
        }

        return $max;
    }
}
