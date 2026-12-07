{{-- ================= LAPORAN PDF ================= --}}
{{-- View khusus untuk render PDF via dompdf (bukan print halaman). --}}
{{-- Gunakan CSS 2.1 + font DejaVu Sans. Jangan pakai Tailwind/Vite di sini. --}}

@php
    $breakdown = $scan->summary['breakdown'] ?? [];
    $breakdownLabels = [
        'malware'    => 'Deteksi Malware',
        'integrity'  => 'Integritas File',
        'suspicious' => 'Fungsi Mencurigakan',
        'headers'    => 'Security Headers',
        'ssl'        => 'SSL / HTTPS',
        'blacklist'  => 'Blacklist',
    ];
    $score = (int) $scan->score;
    $scoreColor = $score <= 20 ? '#059669' : ($score <= 40 ? '#0284c7' : ($score <= 60 ? '#d97706' : ($score <= 80 ? '#ea580c' : '#dc2626')));
    $riskMeta = [
        'safe'     => ['label' => 'AMAN',    'color' => '#059669'],
        'low'      => ['label' => 'RENDAH',  'color' => '#0284c7'],
        'medium'   => ['label' => 'SEDANG',  'color' => '#d97706'],
        'high'     => ['label' => 'TINGGI',  'color' => '#ea580c'],
        'critical' => ['label' => 'KRITIS',  'color' => '#dc2626'],
    ][$scan->risk_level] ?? ['label' => strtoupper($scan->risk_level ?? '-'), 'color' => '#64748b'];
    $sevMeta = [
        'critical' => ['label' => 'CRITICAL', 'color' => '#dc2626', 'bg' => '#fee2e2'],
        'high'     => ['label' => 'HIGH',     'color' => '#ea580c', 'bg' => '#ffedd5'],
        'medium'   => ['label' => 'MEDIUM',   'color' => '#d97706', 'bg' => '#fef3c7'],
        'low'      => ['label' => 'LOW',      'color' => '#0284c7', 'bg' => '#e0f2fe'],
        'info'     => ['label' => 'INFO',     'color' => '#64748b', 'bg' => '#e2e8f0'],
    ];
    $fileStatusMeta = [
        'infected'   => ['label' => 'Terdeteksi',  'color' => '#dc2626', 'bg' => '#fee2e2'],
        'suspicious' => ['label' => 'Mencurigakan','color' => '#d97706', 'bg' => '#fef3c7'],
        'new'        => ['label' => 'Baru',        'color' => '#ea580c', 'bg' => '#ffedd5'],
        'modified'   => ['label' => 'Berubah',     'color' => '#ea580c', 'bg' => '#ffedd5'],
        'removed'    => ['label' => 'Hilang',      'color' => '#64748b', 'bg' => '#e2e8f0'],
        'error'      => ['label' => 'Error',       'color' => '#dc2626', 'bg' => '#fee2e2'],
    ];
    $threatStatusLabels = [
        'open' => 'Terbuka', 'acknowledged' => 'Ditinjau', 'resolved' => 'Selesai', 'false_positive' => 'False Positive',
    ];
    $url = $scan->summary['url'] ?? null;
    $app = app_branding('app_name');
    $footerLink = trim((string) \App\Models\Setting::get('app_footer_url', '')) ?: 'https://security-scanner.trijayasolution.com/';
    $footerPowered = trim((string) \App\Models\Setting::get('app_powered_by', '')) ?: 'Powered by Trijaya Solution';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan {{ $scan->code }}</title>
    <style>
        @page { margin: 12mm 11mm 16mm 11mm; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5px; color: #1e293b; line-height: 1.5; }
        .text-muted { color: #64748b; }
        .mono { font-family: "DejaVu Sans Mono", monospace; font-size: 8.5px; }

        /* ===== Header ===== */
        .header { background: #0b1220; color: #fff; border-radius: 6px; padding: 16px 18px; }
        .header table { width: 100%; }
        .logo-box { width: 74px; }
        .logo-box img { width: 44px; height: 44px; border-radius: 6px; }
        .logo-mark { width: 44px; height: 44px; border-radius: 6px; background: #10b981; color: #0b1220; font-size: 20px; font-weight: bold; text-align: center; line-height: 44px; }
        .header h1 { font-size: 17px; font-weight: bold; }
        .header .sub { font-size: 10px; color: #94a3b8; }
        .header .badge { float: right; background: {{ $riskMeta['color'] }}; color: #ffffff; font-size: 11px; font-weight: bold; padding: 5px 12px; border-radius: 12px; }

        /* ===== Layout ===== */
        .section { margin-top: 14px; page-break-inside: avoid; }
        .section-title { font-size: 11px; font-weight: bold; color: #0b1220; border-left: 3px solid #10b981; padding-left: 8px; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
        .card { border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px 14px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #f1f5f9; color: #475569; text-align: left; font-size: 8.5px; text-transform: uppercase; padding: 6px 8px; border: 1px solid #e2e8f0; }
        table.data td { padding: 6px 8px; border: 1px solid #e2e8f0; vertical-align: top; }
        table.data tr { page-break-inside: avoid; }

        /* ===== Info scan ===== */
        .info-grid { width: 100%; border-collapse: collapse; }
        .info-grid td { padding: 3px 0; font-size: 9.5px; }
        .info-grid td.k { color: #64748b; width: 30%; }
        .info-grid td.v { font-weight: bold; color: #0f172a; }

        /* ===== Skor ===== */
        .score-wrap { width: 100%; }
        .score-num { font-size: 38px; font-weight: bold; color: {{ $scoreColor }}; line-height: 1; }
        .score-num span { font-size: 13px; color: #94a3b8; font-weight: normal; }
        .score-bar-bg { background: #e2e8f0; height: 12px; border-radius: 6px; width: 100%; margin-top: 6px; }
        .score-bar { background: {{ $scoreColor }}; height: 12px; border-radius: 6px; width: {{ max(2, $score) }}%; }
        .score-scale { font-size: 7.5px; color: #94a3b8; font-family: "DejaVu Sans Mono", monospace; }

        .bd-row td { padding: 4px 0; font-size: 9px; }
        .bd-bar-bg { background: #e2e8f0; height: 7px; border-radius: 4px; width: 100%; }
        .bd-bar { height: 7px; border-radius: 4px; }
        .bd-val { color: #334155; font-family: "DejaVu Sans Mono", monospace; text-align: right; width: 34px; }

        .stat { border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px; text-align: center; }
        .stat .n { font-size: 22px; font-weight: bold; }
        .stat .l { font-size: 8px; color: #64748b; text-transform: uppercase; }

        /* ===== Badge ===== */
        .pill { display: inline-block; font-size: 7.5px; font-weight: bold; padding: 2px 7px; border-radius: 8px; color: #fff; text-transform: uppercase; }
        .ok { color: #059669; font-weight: bold; }
        .bad { color: #dc2626; font-weight: bold; }

        .snippet { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px; padding: 6px 8px; font-family: "DejaVu Sans Mono", monospace; font-size: 8px; color: #475569; white-space: pre-wrap; word-break: break-all; }
        .note { background: #fef3c7; border: 1px solid #fde68a; color: #92400e; border-radius: 4px; padding: 6px 10px; font-size: 8.5px; }
        .danger { background: #fee2e2; border: 1px solid #fecaca; color: #991b1b; border-radius: 4px; padding: 6px 10px; font-size: 8.5px; }
        .good { background: #d1fae5; border: 1px solid #a7f3d0; color: #065f46; border-radius: 4px; padding: 6px 10px; font-size: 8.5px; }
        .cell-note { color: #94a3b8; font-size: 8px; text-align: center; padding: 10px 0; }
    </style>
</head>
<body>

    {{-- ===== Header ===== --}}
    <div class="header">
        <table>
            <tr>
                <td class="logo-box">
                    @if($logo)
                        <img src="{{ $logo }}">
                    @else
                        <div class="logo-mark">{{ strtoupper(substr($app, 0, 1)) }}</div>
                    @endif
                </td>
                <td>
                    <h1>Laporan Keamanan Website</h1>
                    <div class="sub">{{ $app }} &bull; Kode Scan <span class="mono" style="color:#e2e8f0">{{ $scan->code }}</span> &bull; Tipe {{ strtoupper($scan->scan_type) }} &bull; {{ strtoupper($scan->trigger) }}</div>
                </td>
                <td style="text-align:right;">
                    <span class="badge">{{ $riskMeta['label'] }}</span>
                </td>
            </tr>
        </table>
    </div>

    {{-- ===== Scan gagal / berjalan ===== --}}
    @if($scan->status === 'failed')
        <div class="section">
            <div class="danger"><b>Scan gagal.</b> {{ $scan->error_message ?? 'Tidak ada pesan error.' }}</div>
        </div>
    @elseif($scan->status !== 'completed')
        <div class="section">
            <div class="note"><b>Scan {{ $scan->status === 'running' ? 'sedang berjalan' : 'menunggu antrean' }}.</b> Laporan lengkap tersedia setelah scan selesai.</div>
        </div>
    @endif

    {{-- ===== Informasi Scan ===== --}}
    <div class="section">
        <div class="section-title">Informasi Scan</div>
        <div class="card">
            <table class="info-grid">
                <tr>
                    <td class="k">Website</td><td class="v">{{ $scan->website?->name ?? '-' }} ({{ $scan->website?->domain ?? '-' }})</td>
                    <td class="k">Status</td><td class="v">{{ ucfirst($scan->status) }}</td>
                </tr>
                <tr>
                    <td class="k">Waktu Mulai</td><td class="v">{{ $scan->started_at?->format('d M Y, H:i') ?? '-' }}</td>
                    <td class="k">Waktu Selesai</td><td class="v">{{ $scan->completed_at?->format('d M Y, H:i') ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="k">Durasi</td><td class="v">{{ $scan->durationLabel() }}</td>
                    <td class="k">Level Risiko</td><td class="v" style="color: {{ $riskMeta['color'] }}">{{ $riskMeta['label'] }}</td>
                </tr>
                <tr>
                    <td class="k">File Discan</td><td class="v">{{ number_format($scan->files_scanned, 0, ',', '.') }}</td>
                    <td class="k">Ancaman Ditemukan</td><td class="v">{{ number_format($scan->threats_found, 0, ',', '.') }}</td>
                </tr>
            </table>
        </div>
    </div>

    @if($scan->status === 'completed')

    {{-- ===== Website Security Score ===== --}}
    <div class="section">
        <div class="section-title">Website Security Score</div>
        <div class="card">
            <table>
                <tr>
                    <td style="width: 130px;">
                        <div class="score-wrap">
                            <div class="score-num">{{ $score }}<span>/100</span></div>
                            <div class="score-bar-bg"><div class="score-bar"></div></div>
                            <div class="score-scale">0&nbsp;AMAN&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;60&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;100&nbsp;KRITIS</div>
                        </div>
                    </td>
                    <td style="padding-left: 16px;">
                        <table style="width: 100%;">
                            @foreach($breakdownLabels as $key => $label)
                                @php
                                    $val = (int) ($breakdown[$key] ?? 0);
                                    $c = $val === 0 ? '#10b981' : ($val >= 15 ? '#dc2626' : ($val >= 8 ? '#ea580c' : '#d97706'));
                                @endphp
                                <tr class="bd-row">
                                    <td style="width: 38%; color:#475569;">{{ $label }}</td>
                                    <td><div class="bd-bar-bg"><div class="bd-bar" style="background: {{ $c }}; width: {{ min(100, $val * 4) }}%;"></div></div></td>
                                    <td class="bd-val">-{{ $val }}</td>
                                </tr>
                            @endforeach
                        </table>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    {{-- ===== Ringkasan & Integrity ===== --}}
    <div class="section">
        <div class="section-title">Ringkasan</div>
        <table style="width: 100%; border-collapse: separate; border-spacing: 8px 0;">
            <tr>
                <td style="width: 25%;"><div class="stat"><div class="n">{{ number_format($scan->files_scanned, 0, ',', '.') }}</div><div class="l">File Discan</div></div></td>
                <td style="width: 25%;"><div class="stat"><div class="n" style="color: {{ $scan->threats_found ? '#dc2626' : '#059669' }}">{{ $scan->threats_found }}</div><div class="l">Ancaman</div></div></td>
                <td style="width: 25%;"><div class="stat"><div class="n" style="color:#059669">{{ (int) ($scan->summary['integrity']['ok'] ?? 0) }}</div><div class="l">File OK</div></div></td>
                <td style="width: 25%;"><div class="stat"><div class="n" style="color:#ea580c">{{ (int) ($scan->summary['integrity']['modified'] ?? 0) + (int) ($scan->summary['integrity']['new'] ?? 0) }}</div><div class="l">Berubah / Baru</div></div></td>
            </tr>
        </table>
    </div>

    {{-- ===== Security Headers & SSL ===== --}}
    @if($url && ($url['headers'] ?? []))
        <div class="section">
            <div class="section-title">Security Headers</div>
            <table class="data">
                <tr><th style="width: 28%;">Header</th><th>Status</th><th>Nilai / Rekomendasi</th></tr>
                @foreach($url['headers'] as $h)
                    <tr>
                        <td style="font-weight: bold;">{{ $h['label'] }}</td>
                        <td style="width: 60px; text-align: center;">{!! $h['present'] ? '<span class="ok">ADA</span>' : '<span class="bad">TIDAK ADA</span>' !!}</td>
                        <td class="text-muted">{{ $h['present'] ? ($h['value'] ?: '-') : ($h['fix'] ?? '') }}</td>
                    </tr>
                @endforeach
            </table>
        </div>

        <div class="section">
            <div class="section-title">Konektivitas &amp; SSL</div>
            <table class="data">
                <tr><th style="width: 30%;">Uji</th><th>Hasil</th></tr>
                <tr><td>Status HTTP</td><td class="mono">{{ $url['http_status'] ?? '-' }}</td></tr>
                <tr><td>DNS</td><td class="mono">{{ $url['dns_resolves'] ? ($url['dns_ip'] ?? 'resolve ok') : 'GAGAL' }}</td></tr>
                <tr><td>Waktu Respons</td><td class="mono">{{ $url['load_time_ms'] ?? '-' }} ms</td></tr>
                @if($url['ssl'] ?? null)
                    <tr><td>Sertifikat SSL</td><td style="color: {{ ($url['ssl']['valid'] ?? false) ? '#059669' : '#dc2626' }}; font-weight: bold;">{{ ($url['ssl']['valid'] ?? false) ? 'Valid' : 'Bermasalah' }} — <span class="text-muted" style="font-weight: normal;">{{ $url['ssl']['reason'] ?? '' }}</span></td></tr>
                    @if($url['ssl']['issuer'] ?? null)
                        <tr><td>Issuer</td><td>{{ $url['ssl']['issuer'] }}</td></tr>
                    @endif
                @endif
                <tr><td>Google Safe Browsing</td><td>{!! ($url['blacklisted'] ?? null) ? '<span class="bad">TERDAFTAR DI BLACKLIST</span>' : '<span class="ok">BERSIH</span>' !!}</td></tr>
                @foreach(($url['errors'] ?? []) as $err)
                    <tr><td class="text-muted">Catatan</td><td class="text-muted">{{ $err }}</td></tr>
                @endforeach
            </table>
        </div>
    @endif

    {{-- ===== Engine ===== --}}
    @if($scan->engines)
        <div class="section">
            <div class="section-title">Engine yang Digunakan</div>
            <table class="data">
                <tr><th style="width: 30%;">Engine</th><th style="width: 25%;">Status</th><th>Detail</th></tr>
                @foreach($scan->engines as $name => $info)
                    @php $st = $info['status'] ?? 'ok'; @endphp
                    <tr>
                        <td class="mono" style="text-transform: uppercase;">{{ $name }}</td>
                        <td style="color: {{ $st === 'ok' ? '#059669' : ($st === 'skipped' ? '#64748b' : '#d97706') }}; font-weight: bold;">{{ strtoupper($st) }}</td>
                        <td class="text-muted">{{ $info['detail'] ?? '' }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    {{-- ===== Ancaman ===== --}}
    <div class="section">
        <div class="section-title">Ancaman Ditemukan ({{ $threats->count() }})</div>
        @if($threats->count())
            <table class="data">
                <tr><th style="width: 54px;">Level</th><th style="width: 60px;">Engine</th><th>Temuan &amp; Detail</th></tr>
                @foreach($threats as $t)
                    @php
                        $sm = $sevMeta[$t->severity] ?? $sevMeta['info'];
                    @endphp
                    <tr>
                        <td><span class="pill" style="background: {{ $sm['color'] }};">{{ $sm['label'] }}</span></td>
                        <td class="mono">{{ strtoupper($t->engine) }}</td>
                        <td>
                            <b>{{ $t->threat_type }}</b>
                            @if($t->status && ($t->status !== 'open'))
                                <span class="text-muted">({{ $threatStatusLabels[$t->status] ?? $t->status }})</span>
                            @endif
                            @if($t->description)
                                <br><span class="text-muted">{{ $t->description }}</span>
                            @endif
                            @if($t->file_path)
                                <br><span class="mono">{{ $t->file_path }}@if($t->line):{{ $t->line }}@endif</span>
                            @endif
                            @if($t->match_snippet)
                                <div class="snippet">{{ \Illuminate\Support\Str::limit($t->match_snippet, 300) }}</div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        @else
            <div class="good">Tidak ada ancaman yang ditemukan pada scan ini.</div>
        @endif
    </div>

    {{-- ===== File bermasalah ===== --}}
    <div class="section">
        <div class="section-title">File Bermasalah ({{ $files->count() }} dari {{ number_format($scan->files_scanned, 0, ',', '.') }} file)</div>
        @if($files->count())
            <table class="data">
                <tr><th>File</th><th style="width: 74px;">Status</th><th style="width: 64px;">Ukuran</th><th style="width: 40px;">Risk</th></tr>
                @foreach($files as $f)
                    @php
                        $fm = $fileStatusMeta[$f->status] ?? null;
                        $bytes = $f->file_size; $units = ['B','KB','MB','GB']; $i = 0;
                        while ($bytes >= 1024 && $i < 3) { $bytes /= 1024; $i++; }
                        $sizeLabel = round($bytes, 1).' '.$units[$i];
                    @endphp
                    <tr>
                        <td class="mono">{{ $f->file_path }}</td>
                        @if($fm)
                            <td><span class="pill" style="background: {{ $fm['color'] }};">{{ $fm['label'] }}</span></td>
                        @else
                            <td class="text-muted">{{ $f->status }}</td>
                        @endif
                        <td class="mono">{{ $sizeLabel }}</td>
                        <td class="mono" style="text-align: center; color: {{ $f->risk_score >= 50 ? '#dc2626' : ($f->risk_score > 0 ? '#d97706' : '#059669') }};">{{ $f->risk_score }}</td>
                    </tr>
                @endforeach
                @if($scan->files()->where('status', '!=', 'clean')->count() > $files->count())
                    <tr><td colspan="4" class="cell-note">Daftar dipotong — menampilkan 150 file dengan risiko tertinggi. Selengkapnya di aplikasi.</td></tr>
                @endif
            </table>
        @else
            <div class="good">Tidak ada file mencurigakan atau terinfeksi. Semua file bersih.</div>
        @endif
    </div>

    @endif {{-- end completed --}}

    {{-- ===== Footer + nomor halaman ===== --}}
    <script type="text/php">
    if (isset($pdf)) {
        $fApp  = {!! json_encode($app) !!};
        $fCode = {!! json_encode($scan->code) !!};
        $fDate = {!! json_encode(now()->format('d M Y H:i')) !!};
        $fLink = {!! json_encode($footerLink) !!};
        $fPowered = {!! json_encode($footerPowered) !!};
        $pdf->page_script(function (int $PAGE_NUM, int $PAGE_COUNT, $pdf, $fontMetrics) use ($fApp, $fCode, $fDate, $fLink, $fPowered) {
            $font = $fontMetrics->getFont("dejavu sans", "normal");
            $bold = $fontMetrics->getFont("dejavu sans", "bold");
            $gray = [0.42, 0.47, 0.55];
            $w = $pdf->get_width();
            $h = $pdf->get_height();
            $pdf->line(31, $h - 36, $w - 31, $h - 36, [0.85, 0.9, 0.94], 0.5);
            $pdf->text(31, $h - 30, $fApp . "  |  Laporan Scan " . $fCode, $font, 7, $gray);
            $txt = "Halaman $PAGE_NUM dari $PAGE_COUNT";
            $pdf->text($w - 31 - $fontMetrics->getTextWidth($txt, $font, 7), $h - 30, $txt, $font, 7, $gray);
            $pdf->text(31, $h - 22, $fLink, $bold, 7, [0.02, 0.59, 0.41]);
            $pdf->text(31 + $fontMetrics->getTextWidth($fLink, $bold, 7) + 5, $h - 22, $fPowered, $font, 7, $gray);
            $txt2 = "Dibuat otomatis " . $fDate;
            $pdf->text($w - 31 - $fontMetrics->getTextWidth($txt2, $font, 7), $h - 22, $txt2, $font, 7, [0.58, 0.64, 0.72]);
        });
    }
    </script>
</body>
</html>
