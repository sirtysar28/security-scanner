<?php

namespace Tests\Feature;

use App\Models\Scan;
use App\Models\User;
use App\Models\Website;
use App\Services\Scanner\ScanOrchestrator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScannerTest extends TestCase
{
    use RefreshDatabase;

    protected Website $website;

    protected function setUp(): void
    {
        parent::setUp();

        // Rule deteksi bawaan dibutuhkan agar skor sesuai ekspektasi
        $this->seed(\Database\Seeders\DetectionRuleSeeder::class);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->website = Website::create([
            'user_id' => $admin->id,
            'name' => 'Demo',
            'domain' => 'demo-site.local',
            'scan_path' => base_path('demo-site'),
            'frequency' => 'manual',
        ]);
    }

    public function test_scan_file_mendeteksi_webshell_dan_menghitung_skor(): void
    {
        $scan = app(ScanOrchestrator::class)->run($this->website, 'file');

        $this->assertSame('completed', $scan->status);
        $this->assertGreaterThan(0, $scan->files_scanned);
        $this->assertGreaterThan(0, $scan->threats_found);
        $this->assertGreaterThan(60, $scan->score);
        $this->assertContains($scan->risk_level, ['high', 'critical']);
        $this->assertGreaterThan(0, $scan->threats()->where('severity', 'critical')->count());

        // Webshell demo harus terdeteksi
        $this->assertGreaterThan(0, $scan->threats()->where('file_path', 'uploads/2026.php')->count());
    }

    public function test_file_bersih_tidak_mememicu_threat(): void
    {
        $scan = app(ScanOrchestrator::class)->run($this->website, 'file');

        $clean = $scan->files()->where('file_path', 'wp-config.php')->first();
        $this->assertNotNull($clean);
        $this->assertContains($clean->status, ['clean', 'new']);
    }

    public function test_integrity_monitoring_mendeteksi_file_berubah(): void
    {
        app(ScanOrchestrator::class)->run($this->website, 'file');

        $path = base_path('demo-site/index.php');
        $orig = (string) file_get_contents($path);
        file_put_contents($path, $orig."\n/* modified by test */");

        $scan2 = app(ScanOrchestrator::class)->run($this->website, 'file');

        file_put_contents($path, $orig); // restore

        $this->assertSame(1, $scan2->summary['integrity']['modified']);
        $this->assertSame(1, $scan2->threats()->where('threat_type', 'File Modified')->count());
    }

    public function test_klasifikasi_risk_level_sesuai_workflow(): void
    {
        $this->assertSame('safe', Scan::riskLevelFromScore(0));
        $this->assertSame('safe', Scan::riskLevelFromScore(20));
        $this->assertSame('low', Scan::riskLevelFromScore(21));
        $this->assertSame('medium', Scan::riskLevelFromScore(41));
        $this->assertSame('high', Scan::riskLevelFromScore(61));
        $this->assertSame('critical', Scan::riskLevelFromScore(81));
        $this->assertSame('critical', Scan::riskLevelFromScore(100));
    }
}
