<?php
// Script test sementara untuk verifikasi render PDF laporan scan.
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Scan;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

$scan = Scan::with('website')->where('status', 'completed')->latest()->first();
if (! $scan) {
    exit("TIDAK ADA SCAN COMPLETED\n");
}

$threats = $scan->threats()->orderByRaw("
    CASE severity
        WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3
        WHEN 'low' THEN 4 ELSE 5 END
")->get();

$files = $scan->files()
    ->where('status', '!=', 'clean')
    ->orderByDesc('risk_score')
    ->limit(150)
    ->get();

$logo = public_path('images/logo.png');
if ($custom = Setting::get('app_logo')) {
    $p = Storage::disk('public')->path($custom);
    $logo = is_file($p) ? $p : $logo;
}
$logo = is_file($logo) ? $logo : null;

$pdf = Pdf::loadView('scans.pdf', compact('scan', 'threats', 'files', 'logo'));
$pdf->setPaper('a4', 'portrait');
$pdf->setOption('isPhpEnabled', true);

file_put_contents(storage_path('app/test-report.pdf'), $pdf->output());
echo 'PDF OK: '.filesize(storage_path('app/test-report.pdf'))." bytes\n";
