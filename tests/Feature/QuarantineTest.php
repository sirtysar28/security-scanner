<?php

namespace Tests\Feature;

use App\Models\QuarantinedFile;
use App\Models\Scan;
use App\Models\SecurityEvent;
use App\Models\Threat;
use App\Models\User;
use App\Models\Website;
use App\Services\QuarantineService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class QuarantineTest extends TestCase
{
    use RefreshDatabase;

    protected string $siteDir;
    protected Website $website;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siteDir = storage_path('app/testing-quarantine-'.uniqid());
        File::ensureDirectoryExists($this->siteDir.'/uploads');

        // Webshell "korban" untuk uji karantina
        File::put($this->siteDir.'/uploads/shell.php', "<?php eval(\$_POST['cmd']); /* WSO */");

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->website = Website::create([
            'user_id' => $this->admin->id,
            'name' => 'Uji Karantina',
            'domain' => 'karantina.test',
            'scan_path' => $this->siteDir,
            'frequency' => 'manual',
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->siteDir);
        parent::tearDown();
    }

    protected function makeThreat(): Threat
    {
        $scan = Scan::create([
            'code' => 'SCN-Q'.uniqid(),
            'website_id' => $this->website->id,
            'scan_type' => 'file',
            'status' => 'completed',
            'trigger' => 'manual',
            'started_at' => now(),
            'completed_at' => now(),
        ]);

        return Threat::create([
            'scan_id' => $scan->id,
            'website_id' => (string) $this->website->id,
            'engine' => 'pattern',
            'threat_type' => 'Webshell (WSO)',
            'severity' => 'critical',
            'signature' => 'webshell-wso',
            'description' => 'Webshell terdeteksi',
            'file_path' => 'uploads/shell.php',
            'status' => 'open',
        ]);
    }

    public function test_karantina_memindahkan_file_keluar_dari_webroot(): void
    {
        $threat = $this->makeThreat();
        $original = $this->siteDir.'/uploads/shell.php';
        $this->assertFileExists($original);

        $item = app(QuarantineService::class)->quarantine($this->website, 'uploads/shell.php', $threat, $this->admin);

        // File asli hilang dari webroot, tersimpan di area karantina
        $this->assertFileDoesNotExist($original);
        $this->assertFileExists($item->quarantine_path);
        $this->assertSame('quarantined', $item->status);
        $this->assertSame('uploads/shell.php', $item->original_path);
        $this->assertEquals($threat->id, $item->threat_id);
        $this->assertStringContainsString('storage/app/quarantine', str_replace('\\', '/', $item->quarantine_path));

        // Event keamanan tercatat
        $this->assertTrue(SecurityEvent::where('event_type', 'file_quarantined')->where('website_id', $this->website->id)->exists());
    }

    public function test_restore_mengembalikan_file_ke_lokasi_asal(): void
    {
        $threat = $this->makeThreat();
        $service = app(QuarantineService::class);
        $item = $service->quarantine($this->website, 'uploads/shell.php', $threat, $this->admin);
        $original = $this->siteDir.'/uploads/shell.php';

        $service->restore($item, $this->admin);

        $this->assertFileExists($original);
        $this->assertStringContainsString('eval', (string) file_get_contents($original));
        $this->assertSame('restored', $item->fresh()->status);
        $this->assertNotNull($item->fresh()->restored_at);
    }

    public function test_hapus_permanen_menghapus_file_dari_karantina(): void
    {
        $threat = $this->makeThreat();
        $service = app(QuarantineService::class);
        $item = $service->quarantine($this->website, 'uploads/shell.php', $threat, $this->admin);

        $service->deleteForever($item, $this->admin);

        $this->assertFileDoesNotExist($item->quarantine_path);
        $this->assertSame('deleted', $item->fresh()->status);
        $this->assertNotNull($item->fresh()->deleted_at);
        $this->assertTrue(SecurityEvent::where('event_type', 'file_deleted')->exists());
    }

    public function test_karantina_menolak_path_traversal(): void
    {
        $service = app(QuarantineService::class);

        $this->assertNull($service->resolveTarget($this->website, '../../secrets.php'));
        $this->assertNull($service->resolveTarget($this->website, 'uploads/../../../etc/passwd'));

        $this->expectException(\RuntimeException::class);
        $service->quarantine($this->website, '../../outside.php', null, $this->admin);
    }

    public function test_file_tidak_dikarantina_dua_kali(): void
    {
        $threat = $this->makeThreat();
        $service = app(QuarantineService::class);
        $first = $service->quarantine($this->website, 'uploads/shell.php', $threat, $this->admin);
        $second = $service->quarantine($this->website, 'uploads/shell.php', $threat, $this->admin);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, QuarantinedFile::where('website_id', $this->website->id)->where('status', 'quarantined')->count());
    }

    public function test_endpoint_karantina_dari_halaman_scan(): void
    {
        $threat = $this->makeThreat();

        $response = $this->actingAs($this->admin)
            ->post(route('threats.quarantine', $threat));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertFileDoesNotExist($this->siteDir.'/uploads/shell.php');
        $this->assertSame('acknowledged', $threat->fresh()->status);

        // Halaman karantina menampilkan item
        $this->actingAs($this->admin)
            ->get(route('quarantine.index'))
            ->assertOk()
            ->assertSee('uploads/shell.php');
    }

    public function test_pengguna_biasa_ditolak_mengkarantina_website_bersama(): void
    {
        $this->website->update(['user_id' => null]); // website "shared"
        $threat = $this->makeThreat();
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)
            ->post(route('threats.quarantine', $threat));

        $response->assertForbidden();
        $this->assertFileExists($this->siteDir.'/uploads/shell.php');
    }

    public function test_hanya_admin_bisa_hapus_permanen_dari_ui(): void
    {
        $threat = $this->makeThreat();
        $item = app(QuarantineService::class)->quarantine($this->website, 'uploads/shell.php', $threat, $this->admin);
        $user = User::factory()->create(['role' => 'user']);
        $this->website->update(['user_id' => $user->id]);

        // Pemilik website bisa karantina/restore tapi bukan hapus permanen
        $this->actingAs($user)->delete(route('quarantine.destroy', $item))->assertForbidden();

        // Admin bisa
        $this->actingAs($this->admin)->delete(route('quarantine.destroy', $item))->assertRedirect();
        $this->assertSame('deleted', $item->fresh()->status);
    }
}
