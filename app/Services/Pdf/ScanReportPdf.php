<?php

namespace App\Services\Pdf;

use App\Models\Scan;
use App\Models\Setting;
use Illuminate\Support\Collection;

/**
 * ScanReportPdf — merangkai Laporan Keamanan Website menjadi PDF asli
 * menggunakan SimplePdf (tanpa dependensi paket eksternal).
 *
 * Konten identik dengan laporan DomPDF (resources/views/scans/pdf.blade.php):
 * header, informasi scan, security score + breakdown, ringkasan, security
 * headers, konektivitas & SSL, engine, ancaman, dan file bermasalah.
 *
 * Dipakai otomatis sebagai fallback saat barryvdh/laravel-dompdf
 * belum ter-install di server — hasilnya tetap file .pdf yang diunduh.
 */
final class ScanReportPdf
{
    protected SimplePdf $pdf;
    protected float $y;

    protected const MARGIN = 30.0;
    protected const BOTTOM = 796.0; // batas konten; footer digambar di bawah garis ini

    protected array $activeCols = [];

    public function __construct(
        protected Scan $scan,
        protected Collection $threats,
        protected Collection $files,
        protected ?string $logoPath = null,
    ) {
        $this->pdf = new SimplePdf;
        $this->y = 118.0; // setelah header
    }

    public function build(): string
    {
        $this->drawHeader();
        $this->drawStatusNote();
        $this->drawInfo();

        if ($this->scan->status === 'completed') {
            $this->drawScore();
            $this->drawStats();
            $this->drawUrlSections();
            $this->drawEngines();
            $this->drawThreats();
            $this->drawFiles();
        }

        $this->drawFooters();

        return $this->pdf->output();
    }

    // ================= Section: Header =================

    protected function drawHeader(): void
    {
        $p = $this->pdf;
        $dark = [11, 18, 32];
        $app = app_branding('app_name');
        $risk = $this->riskMeta();

        $p->rect(self::MARGIN, 36, $this->contentW(), 64, $dark);

        // Logo (JPEG/PNG, termasuk hasil upload dari Pengaturan → Tampilan)
        if ($this->logoPath === null || ! $this->pdf->drawImage($this->logoPath, 40, 46, 44, 44)) {
            $this->pdf->rect(40, 46, 44, 44, [16, 185, 129]);
            $this->pdf->font(SimplePdf::F_BOLD, 20);
            $this->pdf->text(62, 75, mb_strtoupper(mb_substr($app, 0, 1)), $dark, 'center');
        }

        // Judul + subjudul
        $p->font(SimplePdf::F_BOLD, 15);
        $p->text(96, 62, 'Laporan Keamanan Website', [255, 255, 255]);
        $p->font(SimplePdf::F_NORMAL, 8.5);
        $p->text(96, 78, $app.'  |  Kode Scan '.$this->scan->code.'  |  Tipe '.strtoupper($this->scan->scan_type).'  |  '.strtoupper($this->scan->trigger), [148, 163, 184]);

        // Badge level risiko (kanan)
        $p->font(SimplePdf::F_BOLD, 9.5);
        $bw = $p->textWidth($risk['label']) + 18;
        $p->rect(self::MARGIN + $this->contentW() - $bw - 12, 52, $bw, 20, $risk['color']);
        $p->text(self::MARGIN + $this->contentW() - $bw / 2 - 12, 66, $risk['label'], [255, 255, 255], 'center');
    }

    protected function drawStatusNote(): void
    {
        if ($this->scan->status === 'completed') {
            return;
        }

        $msg = $this->scan->status === 'failed'
            ? 'Scan gagal. '.($this->scan->error_message ?? 'Tidak ada pesan error.')
            : 'Scan '.($this->scan->status === 'running' ? 'sedang berjalan' : 'menunggu antrean').'. Laporan lengkap tersedia setelah scan selesai.';

        $this->ensure(34);
        $this->pdf->rect(self::MARGIN, $this->y, $this->contentW(), 26, [254, 226, 226], [220, 38, 38], 0.8);
        $this->pdf->font(SimplePdf::F_NORMAL, 8.5);
        $this->pdf->text(self::MARGIN + 10, $this->y + 17, $this->pdf->wrap($msg, $this->contentW() - 20, 8.5)[0], [153, 27, 27]);
        $this->y += 42;
    }

    // ================= Section: Informasi Scan =================

    protected function drawInfo(): void
    {
        $s = $this->scan;
        $rows = [
            ['Website', ($s->website?->name ?? '-').' ('.($s->website?->domain ?? '-').')', 'Status', ucfirst($s->status)],
            ['Waktu Mulai', $s->started_at?->format('d M Y, H:i') ?? '-', 'Waktu Selesai', $s->completed_at?->format('d M Y, H:i') ?? '-'],
            ['Durasi', $s->durationLabel(), 'Level Risiko', $this->riskMeta()['label']],
            ['File Discan', number_format((float) $s->files_scanned, 0, ',', '.'), 'Ancaman Ditemukan', number_format((float) $s->threats_found, 0, ',', '.')],
        ];

        $this->ensure(100);
        $this->sectionTitle('Informasi Scan');

        $h = count($rows) * 16 + 12;
        $this->pdf->rect(self::MARGIN, $this->y, $this->contentW(), $h, [255, 255, 255], [226, 232, 240]);

        $ry = $this->y + 14;
        foreach ($rows as [$k1, $v1, $k2, $v2]) {
            $this->pdf->font(SimplePdf::F_NORMAL, 8.5);
            $this->pdf->text(self::MARGIN + 12, $ry, $k1, [100, 116, 139]);
            $this->pdf->font(SimplePdf::F_BOLD, 8.5);
            $this->pdf->text(self::MARGIN + 88, $ry, $this->clip($v1, 165), [15, 23, 42]);
            $this->pdf->font(SimplePdf::F_NORMAL, 8.5);
            $this->pdf->text(self::MARGIN + 262, $ry, $k2, [100, 116, 139]);
            $this->pdf->font(SimplePdf::F_BOLD, 8.5);
            $this->pdf->text(self::MARGIN + 352, $ry, $this->clip($v2, 170), $k2 === 'Level Risiko' ? $this->riskMeta()['color'] : [15, 23, 42]);
            $ry += 16;
        }

        $this->y += $h + 16;
    }

    // ================= Section: Score + Breakdown =================

    protected function drawScore(): void
    {
        $score = (int) $this->scan->score;
        $color = $this->scoreColor($score);
        $breakdown = $this->scan->summary['breakdown'] ?? [];

        $this->ensure(128);
        $this->sectionTitle('Website Security Score');

        $h = 96;
        $this->pdf->rect(self::MARGIN, $this->y, $this->contentW(), $h, [255, 255, 255], [226, 232, 240]);

        // Skor besar + bar
        $p = $this->pdf;
        $p->font(SimplePdf::F_BOLD, 30);
        $p->text(self::MARGIN + 14, $this->y + 40, (string) $score, $color);
        $numW = $p->textWidth((string) $score, 30, SimplePdf::F_BOLD);
        $p->font(SimplePdf::F_NORMAL, 10);
        $p->text(self::MARGIN + 14 + $numW + 2, $this->y + 40, '/100', [148, 163, 184]);

        $barX = self::MARGIN + 14;
        $barW = 150;
        $p->rect($barX, $this->y + 54, $barW, 10, [226, 232, 240]);
        $p->rect($barX, $this->y + 54, max(2, (int) round($barW * $score / 100)), 10, $color);

        $p->font(SimplePdf::F_MONO, 6.5);
        $p->text($barX, $this->y + 76, '0 AMAN', [148, 163, 184]);
        $p->text($barX + $barW, $this->y + 76, '100 KRITIS', [148, 163, 184], 'right');

        // Breakdown per kategori
        $labels = [
            'malware' => 'Deteksi Malware',
            'integrity' => 'Integritas File',
            'suspicious' => 'Fungsi Mencurigakan',
            'headers' => 'Security Headers',
            'ssl' => 'SSL / HTTPS',
            'blacklist' => 'Blacklist',
        ];
        $bx = self::MARGIN + 200;
        $by = $this->y + 18;
        foreach ($labels as $key => $label) {
            $val = (int) ($breakdown[$key] ?? 0);
            $bc = $val === 0 ? [16, 185, 129] : ($val >= 15 ? [220, 38, 38] : ($val >= 8 ? [234, 88, 12] : [217, 119, 6]));

            $p->font(SimplePdf::F_NORMAL, 8.5);
            $p->text($bx, $by + 7, $label, [71, 85, 105]);
            $p->rect($bx + 118, $by, 180, 7, [226, 232, 240]);
            $p->rect($bx + 118, $by, max($val > 0 ? 3 : 0, (int) round(180 * min(100, $val * 4) / 100)), 7, $bc);
            $p->font(SimplePdf::F_MONO, 8);
            $p->text($bx + 302, $by + 7, '-'.$val, [51, 65, 85]);

            $by += 12.5;
        }

        $this->y += $h + 16;
    }

    // ================= Section: Ringkasan (stat boxes) =================

    protected function drawStats(): void
    {
        $s = $this->scan;
        $ig = $s->summary['integrity'] ?? [];
        $boxes = [
            ['n' => number_format((float) $s->files_scanned, 0, ',', '.'), 'l' => 'FILE DISCAN', 'c' => [30, 41, 59]],
            ['n' => (string) $s->threats_found, 'l' => 'ANCAMAN', 'c' => $s->threats_found ? [220, 38, 38] : [5, 150, 105]],
            ['n' => (string) (int) ($ig['ok'] ?? 0), 'l' => 'FILE OK', 'c' => [5, 150, 105]],
            ['n' => (string) ((int) ($ig['modified'] ?? 0) + (int) ($ig['new'] ?? 0)), 'l' => 'BERUBAH / BARU', 'c' => [234, 88, 12]],
        ];

        $this->ensure(70);
        $this->sectionTitle('Ringkasan');

        $bw = ($this->contentW() - 24) / 4;
        foreach ($boxes as $i => $b) {
            $bx = self::MARGIN + $i * ($bw + 8);
            $this->pdf->rect($bx, $this->y, $bw, 40, [255, 255, 255], [226, 232, 240]);
            $this->pdf->font(SimplePdf::F_BOLD, 15);
            $this->pdf->text($bx + $bw / 2, $this->y + 19, $b['n'], $b['c'], 'center');
            $this->pdf->font(SimplePdf::F_NORMAL, 6.5);
            $this->pdf->text($bx + $bw / 2, $this->y + 32, $b['l'], [100, 116, 139], 'center');
        }

        $this->y += 56;
    }

    // ================= Section: Headers & SSL =================

    protected function drawUrlSections(): void
    {
        $url = $this->scan->summary['url'] ?? null;
        if (! $url || empty($url['headers'])) {
            return;
        }

        // --- Security Headers ---
        $this->sectionTitle('Security Headers');
        $this->newTable([
            ['label' => 'Header', 'w' => 150],
            ['label' => 'Status', 'w' => 70, 'center' => true],
            ['label' => 'Nilai / Rekomendasi', 'w' => $this->contentW() - 220],
        ]);

        foreach ($url['headers'] as $h) {
            $present = (bool) ($h['present'] ?? false);
            $this->tableRow([
                ['text' => (string) ($h['label'] ?? '-'), 'bold' => true],
                ['text' => $present ? 'ADA' : 'TIDAK ADA', 'center' => true, 'color' => $present ? [5, 150, 105] : [220, 38, 38], 'bold' => true, 'size' => 7],
                ['text' => $present ? (($h['value'] ?? '') ?: '-') : ($h['fix'] ?? ''), 'color' => [100, 116, 139]],
            ]);
        }
        $this->endTable();

        // --- Konektivitas & SSL ---
        $this->sectionTitle('Konektivitas & SSL');
        $this->newTable([
            ['label' => 'Uji', 'w' => 140],
            ['label' => 'Hasil', 'w' => $this->contentW() - 140],
        ]);

        $ssl = $url['ssl'] ?? null;
        $rows = [
            [['text' => 'Status HTTP'], ['text' => (string) ($url['http_status'] ?? '-'), 'mono' => true]],
            [['text' => 'DNS'], ['text' => ($url['dns_resolves'] ?? false) ? ($url['dns_ip'] ?? 'resolve ok') : 'GAGAL', 'mono' => true]],
            [['text' => 'Waktu Respons'], ['text' => ($url['load_time_ms'] ?? '-').' ms', 'mono' => true]],
            [['text' => 'Google Safe Browsing'], ['text' => ($url['blacklisted'] ?? null) ? 'TERDAFTAR DI BLACKLIST' : 'BERSIH', 'bold' => true, 'color' => ($url['blacklisted'] ?? null) ? [220, 38, 38] : [5, 150, 105]]],
        ];
        if ($ssl) {
            $rows[] = [['text' => 'Sertifikat SSL'], ['text' => (($ssl['valid'] ?? false) ? 'Valid' : 'Bermasalah').' — '.($ssl['reason'] ?? ''), 'bold' => true, 'color' => ($ssl['valid'] ?? false) ? [5, 150, 105] : [220, 38, 38]]];
            if (! empty($ssl['issuer'])) {
                $rows[] = [['text' => 'Issuer'], ['text' => (string) $ssl['issuer']]];
            }
        }
        foreach (($url['errors'] ?? []) as $err) {
            $rows[] = [['text' => 'Catatan', 'color' => [100, 116, 139]], ['text' => (string) $err, 'color' => [100, 116, 139]]];
        }
        foreach ($rows as $r) {
            $this->tableRow($r);
        }
        $this->endTable();
    }

    // ================= Section: Engine =================

    protected function drawEngines(): void
    {
        $engines = $this->scan->engines ?? [];
        if ($engines === []) {
            return;
        }

        $this->sectionTitle('Engine yang Digunakan');
        $this->newTable([
            ['label' => 'Engine', 'w' => 95],
            ['label' => 'Status', 'w' => 75],
            ['label' => 'Detail', 'w' => $this->contentW() - 170],
        ]);

        foreach ($engines as $name => $info) {
            $st = $info['status'] ?? 'ok';
            $color = $st === 'ok' ? [5, 150, 105] : ($st === 'skipped' ? [100, 116, 139] : [217, 119, 6]);
            $this->tableRow([
                ['text' => strtoupper((string) $name), 'mono' => true],
                ['text' => strtoupper($st), 'bold' => true, 'color' => $color, 'size' => 7.5],
                ['text' => (string) ($info['detail'] ?? ''), 'color' => [100, 116, 139]],
            ]);
        }
        $this->endTable();
    }

    // ================= Section: Ancaman =================

    protected function drawThreats(): void
    {
        $this->sectionTitle('Ancaman Ditemukan ('.$this->threats->count().')');

        if ($this->threats->isEmpty()) {
            $this->goodBox('Tidak ada ancaman yang ditemukan pada scan ini.');

            return;
        }

        $statusLabels = ['open' => 'Terbuka', 'acknowledged' => 'Ditinjau', 'resolved' => 'Selesai', 'false_positive' => 'False Positive'];
        $this->newTable([
            ['label' => 'Level', 'w' => 54],
            ['label' => 'Engine', 'w' => 62],
            ['label' => 'Temuan & Detail', 'w' => $this->contentW() - 116],
        ]);

        foreach ($this->threats as $t) {
            $sm = $this->sevMeta($t->severity);
            $contentW = $this->contentW() - 116;

            // Susun blok konten kolom "Temuan & Detail"
            $blocks = [];
            $statusNote = ($t->status && $t->status !== 'open') ? ' ('.($statusLabels[$t->status] ?? $t->status).')' : '';
            $blocks[] = ['lines' => $this->pdf->wrap((string) $t->threat_type, $contentW - 6, 8.5, SimplePdf::F_BOLD), 'font' => SimplePdf::F_BOLD, 'size' => 8.5, 'color' => [15, 23, 42], 'lh' => 10, 'note' => trim($statusNote)];
            if ($t->description) {
                $blocks[] = ['lines' => $this->pdf->wrap((string) $t->description, $contentW - 6, 7.8), 'font' => SimplePdf::F_NORMAL, 'size' => 7.8, 'color' => [100, 116, 139], 'lh' => 9.3];
            }
            if ($t->file_path) {
                $blocks[] = ['lines' => $this->pdf->wrap($t->file_path.($t->line ? ':'.$t->line : ''), $contentW - 6, 7.5, SimplePdf::F_MONO), 'font' => SimplePdf::F_MONO, 'size' => 7.5, 'color' => [71, 85, 105], 'lh' => 9];
            }

            $snippet = $t->match_snippet ? mb_strimwidth((string) $t->match_snippet, 0, 300, '…') : null;
            if ($snippet !== null) {
                $lines = $this->pdf->wrap($snippet, $contentW - 16, 7, SimplePdf::F_MONO);
                $blocks[] = ['lines' => $lines, 'font' => SimplePdf::F_MONO, 'size' => 7, 'color' => [71, 85, 105], 'lh' => 8.6, 'snippet' => true];
            }

            $contentH = 0;
            foreach ($blocks as $b) {
                $contentH += count($b['lines']) * $b['lh'] + 2;
            }
            $contentH = max($contentH, 14);

            $rowH = max(20, $contentH + 8);
            $this->ensureRow($rowH);
            $this->drawRowBackground($rowH);

            $cx = self::MARGIN;
            foreach ($this->activeCols as $ci => $col) {
                $cw = $col['w'];
                if ($ci === 2) {
                    // kolom konten (blok bertingkat)
                    $by = $this->y + 6;
                    foreach ($blocks as $b) {
                        if ($b['snippet'] ?? false) {
                            $boxH = count($b['lines']) * $b['lh'] + 5;
                            $this->pdf->rect($cx + 4, $by - 1, $cw - 8, $boxH, [248, 250, 252], [226, 232, 240], 0.4);
                        }
                        $ly = $by;
                        foreach ($b['lines'] as $li => $line) {
                            $x = $cx + ($b['snippet'] ?? false ? 10 : 6);
                            $this->pdf->font($b['font'], $b['size']);
                            $this->pdf->text($x, $ly + 7, $line, $b['color']);
                            // catatan status mengikuti baris judul
                            if ($li === 0 && ($b['note'] ?? '') !== '') {
                                $w = $this->pdf->textWidth($line, $b['size'], $b['font']);
                                $this->pdf->font(SimplePdf::F_NORMAL, 7.5);
                                $this->pdf->text($x + $w + 3, $ly + 7, $b['note'], [100, 116, 139]);
                            }
                            $ly += $b['lh'];
                        }
                        $by = $ly + 2;
                    }
                } elseif ($ci === 0) {
                    $this->pdf->font(SimplePdf::F_BOLD, 6.5);
                    $pw = $this->pdf->textWidth($sm['label'], 6.5, SimplePdf::F_BOLD) + 10;
                    $this->pdf->rect($cx + 5, $this->y + ($rowH - 13) / 2, $pw, 12, $sm['color']);
                    $this->pdf->text($cx + 5 + $pw / 2, $this->y + ($rowH - 13) / 2 + 8.5, $sm['label'], [255, 255, 255], 'center');
                } else {
                    $this->pdf->font(SimplePdf::F_MONO, 7.5);
                    $this->pdf->text($cx + 5, $this->y + $rowH / 2 + 2.5, strtoupper((string) $t->engine), [51, 65, 85]);
                }
                $cx += $cw;
            }

            $this->y += $rowH;
        }
        $this->endTable();
    }

    // ================= Section: File bermasalah =================

    protected function drawFiles(): void
    {
        $totalProblem = $this->scan->files()->where('status', '!=', 'clean')->count();
        $this->sectionTitle('File Bermasalah ('.$this->files->count().' dari '.number_format((float) $this->scan->files_scanned, 0, ',', '.').' file)');

        if ($this->files->isEmpty()) {
            $this->goodBox('Tidak ada file mencurigakan atau terinfeksi. Semua file bersih.');

            return;
        }

        $this->newTable([
            ['label' => 'File', 'w' => 291],
            ['label' => 'Status', 'w' => 84, 'center' => true],
            ['label' => 'Ukuran', 'w' => 76, 'center' => true],
            ['label' => 'Risk', 'w' => $this->contentW() - 451, 'center' => true],
        ]);

        foreach ($this->files as $f) {
            $fm = $this->fileMeta($f->status);
            $riskColor = $f->risk_score >= 50 ? [220, 38, 38] : ($f->risk_score > 0 ? [217, 119, 6] : [5, 150, 105]);
            $this->tableRow([
                ['text' => (string) $f->file_path, 'mono' => true, 'size' => 7.5],
                $fm ? ['pill' => $fm] : ['text' => (string) $f->status, 'color' => [100, 116, 139], 'center' => true, 'size' => 7.5],
                ['text' => $f->sizeLabel(), 'mono' => true, 'center' => true, 'size' => 7.5],
                ['text' => (string) $f->risk_score, 'mono' => true, 'center' => true, 'color' => $riskColor, 'bold' => true],
            ]);
        }

        if ($totalProblem > $this->files->count()) {
            $this->tableRow([['text' => 'Daftar dipotong — menampilkan 150 file dengan risiko tertinggi. Selengkapnya di aplikasi.', 'color' => [100, 116, 139], 'span' => true, 'italicish' => true]]);
        }
        $this->endTable();
    }

    // ================= Tabel generik =================

    protected function newTable(array $cols): void
    {
        $this->activeCols = $cols;
        $this->drawTableHeader();
    }

    protected function drawTableHeader(): void
    {
        $h = 16;
        $this->ensure($h + 22);
        $this->pdf->rect(self::MARGIN, $this->y, $this->contentW(), $h, [241, 245, 249]);
        $cx = self::MARGIN;
        foreach ($this->activeCols as $col) {
            $this->pdf->font(SimplePdf::F_BOLD, 7.5);
            $this->pdf->text($cx + 5, $this->y + 11, strtoupper($col['label']), [71, 85, 105]);
            $cx += $col['w'];
        }
        $this->drawColSeparators($this->y, $this->y + $h);
        $this->pdf->rect(self::MARGIN, $this->y, $this->contentW(), $h, null, [203, 213, 225], 0.7);
        $this->y += $h;
    }

    /** @param array $cells spesifikasi tiap sel: ['text'|'pill', ...opsi] */
    protected function tableRow(array $cells): void
    {
        // Hitung tinggi baris
        $rowH = 18;
        $wrapped = [];
        foreach ($cells as $ci => $cell) {
            $cw = $this->activeCols[$ci]['w'] - 10;
            if (isset($cell['pill'])) {
                $wrapped[$ci] = null;
                $rowH = max($rowH, 22);

                continue;
            }
            $size = $cell['size'] ?? 8;
            $font = ($cell['mono'] ?? false) ? SimplePdf::F_MONO : (($cell['bold'] ?? false) ? SimplePdf::F_BOLD : SimplePdf::F_NORMAL);
            $lines = $this->pdf->wrap((string) ($cell['text'] ?? ''), $cw, $size, $font);
            $wrapped[$ci] = $lines;
            $rowH = max($rowH, count($lines) * ($size + 2.6) + 8);
        }

        $this->ensureRow($rowH);
        $this->drawRowBackground($rowH);

        $cx = self::MARGIN;
        foreach ($cells as $ci => $cell) {
            $cw = $this->activeCols[$ci]['w'];
            $col = $this->activeCols[$ci];

            if (isset($cell['pill'])) {
                $p = $cell['pill'];
                $this->pdf->font(SimplePdf::F_BOLD, 6.5);
                $pw = min($cw - 10, $this->pdf->textWidth($p['label'], 6.5, SimplePdf::F_BOLD) + 10);
                $px = $cx + (($col['center'] ?? false) ? ($cw - $pw) / 2 : 4);
                $this->pdf->rect($px, $this->y + ($rowH - 13) / 2, $pw, 12, $p['color']);
                $this->pdf->text($px + $pw / 2, $this->y + ($rowH - 13) / 2 + 8.5, $p['label'], [255, 255, 255], 'center');
            } else {
                $size = $cell['size'] ?? 8;
                $font = ($cell['mono'] ?? false) ? SimplePdf::F_MONO : (($cell['bold'] ?? false) ? SimplePdf::F_BOLD : SimplePdf::F_NORMAL);
                $color = $cell['color'] ?? [30, 41, 59];
                $align = ($cell['center'] ?? false) || ($col['center'] ?? false) ? 'center' : 'left';
                $tx = $align === 'center' ? $cx + $cw / 2 : $cx + 5;
                $ly = $this->y + 7;
                foreach ($wrapped[$ci] as $line) {
                    $this->pdf->font($font, $size);
                    $this->pdf->text($tx, $ly, $line, $color, $align);
                    $ly += $size + 2.6;
                }
            }
            $cx += $cw;
        }

        $this->y += $rowH;
    }

    protected function endTable(): void
    {
        $this->pdf->line(self::MARGIN, $this->y, self::MARGIN + $this->contentW(), $this->y, [203, 213, 225], 0.7);
        $this->y += 14;
        $this->activeCols = [];
    }

    // ================= Util gambar =================

    protected float $lastRowH = 0;

    protected function drawRowBackground(float $h): void
    {
        // garis kolom pemisah + border tepi kiri/kanan + garis bawah baris
        $this->pdf->line(self::MARGIN, $this->y, self::MARGIN, $this->y + $h, [226, 232, 240], 0.4);
        $this->pdf->line(self::MARGIN + $this->contentW(), $this->y, self::MARGIN + $this->contentW(), $this->y + $h, [226, 232, 240], 0.4);
        $this->drawColSeparators($this->y, $this->y + $h);
        $this->pdf->line(self::MARGIN, $this->y + $h, self::MARGIN + $this->contentW(), $this->y + $h, [226, 232, 240], 0.4);
        $this->lastRowH = $h;
    }

    protected function drawColSeparators(float $y1, float $y2): void
    {
        $cx = self::MARGIN;
        $cols = $this->activeCols;
        $n = count($cols);
        foreach ($cols as $i => $col) {
            if ($i === $n - 1) {
                break;
            }
            $cx += $col['w'];
            $this->pdf->line($cx, $y1, $cx, $y2, [226, 232, 240], 0.4);
        }
    }

    protected function ensureRow(float $needed): void
    {
        if ($this->y + $needed > self::BOTTOM) {
            $this->pdf->line(self::MARGIN, $this->y, self::MARGIN + $this->contentW(), $this->y, [203, 213, 225], 0.7);
            $this->pdf->newPage();
            $this->y = 46.0;
            if ($this->activeCols !== []) {
                $this->drawTableHeader();
            }
        }
    }

    protected function ensure(float $needed): void
    {
        if ($this->y + $needed > self::BOTTOM) {
            $this->pdf->newPage();
            $this->y = 46.0;
            $this->activeCols = [];
        }
    }

    protected function sectionTitle(string $text): void
    {
        $this->ensure(34);
        $this->pdf->rect(self::MARGIN, $this->y - 9, 3, 12, [16, 185, 129]);
        $this->pdf->font(SimplePdf::F_BOLD, 11);
        $this->pdf->text(self::MARGIN + 11, $this->y, $text, [11, 18, 32]);
        $this->y += 18;
    }

    protected function goodBox(string $text): void
    {
        $this->ensure(36);
        $this->pdf->rect(self::MARGIN, $this->y, $this->contentW(), 24, [236, 253, 245], [167, 243, 208], 0.8);
        $this->pdf->font(SimplePdf::F_BOLD, 8.5);
        $this->pdf->text(self::MARGIN + 10, $this->y + 16, $text, [5, 150, 105]);
        $this->y += 40;
    }

    protected function drawFooters(): void
    {
        $total = $this->pdf->pageCount();
        $app = app_branding('app_name');
        $date = now()->format('d M Y H:i');

        // Link domain & powered by — dapat diubah via Pengaturan → Tampilan (kosong = default)
        $link = trim((string) Setting::get('app_footer_url', '')) ?: 'https://security-scanner.trijayasolution.com/';
        $poweredBy = trim((string) Setting::get('app_powered_by', '')) ?: 'Powered by Trijaya Solution';

        for ($i = 0; $i < $total; $i++) {
            $this->pdf->setActivePage($i);
            $H = $this->pdf->pageHeight();
            $this->pdf->line(self::MARGIN, $H - 36, self::MARGIN + $this->contentW(), $H - 36, [217, 226, 236], 0.5);

            $this->pdf->font(SimplePdf::F_NORMAL, 7);
            $this->pdf->text(self::MARGIN, $H - 25, $app.'  |  Laporan Scan '.$this->scan->code, [107, 114, 128]);
            $this->pdf->text(self::MARGIN + $this->contentW(), $H - 25, "Halaman ".($i + 1)." dari $total", [107, 114, 128], 'right');

            $this->pdf->font(SimplePdf::F_BOLD, 7);
            $this->pdf->text(self::MARGIN, $H - 14, $link, [5, 150, 105]);
            $linkW = $this->pdf->textWidth($link, 7, SimplePdf::F_BOLD);
            $this->pdf->font(SimplePdf::F_NORMAL, 7);
            $this->pdf->text(self::MARGIN + $linkW + 5, $H - 14, $poweredBy, [107, 114, 128]);
            $this->pdf->text(self::MARGIN + $this->contentW(), $H - 14, 'Dibuat otomatis '.$date, [148, 163, 184], 'right');
        }
    }

    // ================= Helper meta =================

    protected function contentW(): float
    {
        return $this->pdf->pageWidth() - self::MARGIN * 2;
    }

    protected function clip(string $text, float $maxWidth): string
    {
        if ($this->pdf->textWidth($text, 8.5, SimplePdf::F_BOLD) <= $maxWidth) {
            return $text;
        }
        while ($text !== '' && $this->pdf->textWidth($text.'…', 8.5, SimplePdf::F_BOLD) > $maxWidth) {
            $text = mb_substr($text, 0, -1);
        }

        return $text.'…';
    }

    protected function scoreColor(int $score): array
    {
        return match (true) {
            $score <= 20 => [5, 150, 105],
            $score <= 40 => [2, 132, 199],
            $score <= 60 => [217, 119, 6],
            $score <= 80 => [234, 88, 12],
            default => [220, 38, 38],
        };
    }

    protected function riskMeta(): array
    {
        return [
            'safe' => ['label' => 'AMAN', 'color' => [5, 150, 105]],
            'low' => ['label' => 'RENDAH', 'color' => [2, 132, 199]],
            'medium' => ['label' => 'SEDANG', 'color' => [217, 119, 6]],
            'high' => ['label' => 'TINGGI', 'color' => [234, 88, 12]],
            'critical' => ['label' => 'KRITIS', 'color' => [220, 38, 38]],
        ][$this->scan->risk_level] ?? ['label' => strtoupper($this->scan->risk_level ?? '-'), 'color' => [100, 116, 139]];
    }

    protected function sevMeta(string $severity): array
    {
        return [
            'critical' => ['label' => 'CRITICAL', 'color' => [220, 38, 38]],
            'high' => ['label' => 'HIGH', 'color' => [234, 88, 12]],
            'medium' => ['label' => 'MEDIUM', 'color' => [217, 119, 6]],
            'low' => ['label' => 'LOW', 'color' => [2, 132, 199]],
        ][$severity] ?? ['label' => 'INFO', 'color' => [100, 116, 139]];
    }

    protected function fileMeta(string $status): ?array
    {
        return [
            'infected' => ['label' => 'Terdeteksi', 'color' => [220, 38, 38]],
            'suspicious' => ['label' => 'Mencurigakan', 'color' => [217, 119, 6]],
            'new' => ['label' => 'Baru', 'color' => [234, 88, 12]],
            'modified' => ['label' => 'Berubah', 'color' => [234, 88, 12]],
            'removed' => ['label' => 'Hilang', 'color' => [100, 116, 139]],
            'error' => ['label' => 'Error', 'color' => [220, 38, 38]],
        ][$status] ?? null;
    }
}
