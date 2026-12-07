<?php

namespace Tests\Feature;

use App\Models\Scan;
use App\Models\User;
use App\Models\Website;
use App\Services\Pdf\ScanReportPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PdfExportTest extends TestCase
{
    use RefreshDatabase;

    protected Website $website;
    protected User $admin;
    protected Scan $scan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\DetectionRuleSeeder::class);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->website = Website::create([
            'user_id' => $this->admin->id,
            'name' => 'Demo',
            'domain' => 'demo-site.local',
            'scan_path' => base_path('demo-site'),
            'frequency' => 'manual',
        ]);
        $this->scan = app(\App\Services\Scanner\ScanOrchestrator::class)->run($this->website, 'file');
    }

    public function test_export_pdf_menghasilkan_dokumen_pdf(): void
    {
        if (! class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $this->markTestSkipped('Paket barryvdh/laravel-dompdf tidak ter-install.');
        }

        $response = $this->actingAs($this->admin)->get(route('scans.pdf', $this->scan));

        $response->assertOk();
        $this->assertStringStartsWith('application/pdf', (string) $response->headers->get('Content-Type'));
    }

    public function test_engine_pdf_bawaan_menghasilkan_pdf_asli(): void
    {
        // Jalur fallback saat dompdf tidak ter-install — tetap harus file .pdf sungguhan
        $report = new ScanReportPdf(
            $this->scan->load('website'),
            $this->scan->threats()->get(),
            $this->scan->files()->where('status', '!=', 'clean')->get(),
        );

        $binary = $report->build();

        $this->assertStringStartsWith("%PDF-1.4", $binary);
        $this->assertStringContainsString('/Type /Catalog', $binary);
        $this->assertStringContainsString('/BaseFont /Helvetica-Bold', $binary);
        $this->assertStringContainsString('Halaman 1 dari', $binary);
        $this->assertStringEndsWith("%%EOF\n", $binary);
        $this->assertGreaterThan(2000, strlen($binary));
    }

    public function test_engine_pdf_bawaan_dengan_logo_jpeg(): void
    {
        // Buat JPEG kecil sebagai logo
        $logoPath = storage_path('app/test-logo.jpg');
        $im = imagecreatetruecolor(24, 24);
        imagefill($im, 0, 0, imagecolorallocate($im, 16, 185, 129));
        imagejpeg($im, $logoPath);

        $report = new ScanReportPdf(
            $this->scan->load('website'),
            $this->scan->threats()->get(),
            $this->scan->files()->where('status', '!=', 'clean')->get(),
            $logoPath,
        );
        $binary = $report->build();
        @unlink($logoPath);

        $this->assertStringStartsWith("%PDF-1.4", $binary);
        $this->assertStringContainsString('/Subtype /Image', $binary);
        $this->assertStringContainsString('/Filter /DCTDecode', $binary);
    }

    public function test_engine_pdf_bawaan_dengan_logo_png_besar_mirip_upload(): void
    {
        // Logo PNG besar RGB (meniru logo default hasil upload 1254×1254)
        $logoPath = storage_path('app/test-logo-big.png');
        $im = imagecreatetruecolor(600, 600);
        imagefill($im, 0, 0, imagecolorallocate($im, 11, 18, 32));
        imagepng($im, $logoPath);

        $report = new ScanReportPdf(
            $this->scan->load('website'),
            $this->scan->threats()->get(),
            $this->scan->files()->where('status', '!=', 'clean')->get(),
            $logoPath,
        );
        $binary = $report->build();
        @unlink($logoPath);

        $this->assertStringContainsString('/Subtype /Image', $binary);
        $this->assertStringContainsString('/Filter /FlateDecode', $binary);
        // Downscale GD menjaga ukuran tetap wajar (piksel maks 400×400 = 480.000 bytes sebelum deflate)
        $this->assertLessThan(1024 * 1024, strlen($binary));
    }

    public function test_engine_pdf_bawaan_dengan_logo_png_transparan(): void
    {
        // PNG RGBA transparan → harus menghasilkan SMask
        $logoPath = storage_path('app/test-logo-alpha.png');
        $im = imagecreatetruecolor(32, 32);
        imagealphablending($im, false);
        imagesavealpha($im, true);
        $trans = imagecolorallocatealpha($im, 0, 0, 0, 127);
        imagefill($im, 0, 0, $trans);
        imagefilledellipse($im, 16, 16, 24, 24, imagecolorallocate($im, 16, 185, 129));
        imagepng($im, $logoPath);

        $report = new ScanReportPdf(
            $this->scan->load('website'),
            $this->scan->threats()->get(),
            $this->scan->files()->where('status', '!=', 'clean')->get(),
            $logoPath,
        );
        $binary = $report->build();
        @unlink($logoPath);

        $this->assertStringContainsString('/ColorSpace /DeviceGray', $binary); // SMask
        $this->assertStringContainsString('/SMask ', $binary);
    }

    public function test_stream_gambar_terkodek_valid_zlib_dengan_ukuran_tepat(): void
    {
        // Regresi: FlateDecode PDF wajib format zlib (RFC1950) + panjang dekompresi
        // harus persis width×height×3 — kalau tidak, viewer gagal dengan
        // "Insufficient data for an image" dan logo tidak tampil.
        $logoPath = storage_path('app/test-logo-rgb.png');
        $im = imagecreatetruecolor(64, 48);
        imagefill($im, 0, 0, imagecolorallocate($im, 11, 18, 32));
        imagepng($im, $logoPath);
        imagedestroy($im);

        $report = new ScanReportPdf(
            $this->scan->load('website'),
            $this->scan->threats()->get(),
            $this->scan->files()->where('status', '!=', 'clean')->get(),
            $logoPath,
        );
        $binary = $report->build();
        @unlink($logoPath);

        // Ekstrak semua stream gambar XObject dari PDF
        preg_match_all('/\/Width (\d+) \/Height (\d+) \/ColorSpace \/DeviceRGB \/BitsPerComponent 8 \/Filter \/FlateDecode[^>]*\/Length (\d+) >>\nstream\n/s', $binary, $m, PREG_SET_ORDER);
        $this->assertNotEmpty($m, 'Objek gambar tidak ditemukan di PDF.');

        foreach ($m as $img) {
            [$full, $w, $h, $length] = $img;
            $start = strpos($binary, $full) + strlen($full);
            $data = substr($binary, $start, (int) $length);

            // Harus bisa didekompres sebagai zlib (bukan raw deflate)
            $pixels = @gzuncompress($data);
            $this->assertNotFalse($pixels, 'Data gambar bukan format zlib yang valid.');
            $this->assertSame((int) $w * (int) $h * 3, strlen($pixels), 'Panjang piksel tidak cocok dengan dimensi gambar.');
        }
    }

    public function test_footer_pdf_memuat_link_domain_dan_powered_by(): void
    {
        $report = new ScanReportPdf(
            $this->scan->load('website'),
            $this->scan->threats()->get(),
            $this->scan->files()->where('status', '!=', 'clean')->get(),
        );
        $binary = $report->build();

        $this->assertStringContainsString('security-scanner.trijayasolution.com', $binary);
        $this->assertStringContainsString('Powered by Trijaya Solution', $binary);
    }

    public function test_footer_pdf_mengikuti_pengaturan_yang_diubah(): void
    {
        \App\Models\Setting::set('app_footer_url', 'https://perusahaan.example.com/');
        \App\Models\Setting::set('app_powered_by', 'Powered by Perusahaan');

        $report = new ScanReportPdf(
            $this->scan->load('website'),
            $this->scan->threats()->get(),
            $this->scan->files()->where('status', '!=', 'clean')->get(),
        );
        $binary = $report->build();

        $this->assertStringContainsString('perusahaan.example.com', $binary);
        $this->assertStringContainsString('Powered by Perusahaan', $binary);
        $this->assertStringNotContainsString('Powered by Trijaya Solution', $binary);
    }

    public function test_engine_pdf_bawaan_laporan_sedang_berjalan(): void
    {
        $this->scan->update(['status' => 'running', 'score' => null, 'risk_level' => null, 'summary' => null, 'engines' => null]);

        $report = new ScanReportPdf(
            $this->scan->load('website'),
            $this->scan->threats()->get(),
            $this->scan->files()->where('status', '!=', 'clean')->get(),
        );

        $this->assertStringStartsWith("%PDF-1.4", $report->build());
    }
}
