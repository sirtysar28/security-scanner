<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Website;
use Database\Seeders\DetectionRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_halaman_utama_render_sempurna(): void
    {
        $this->seed(DetectionRuleSeeder::class);
        $admin = User::factory()->create(['role' => 'admin']);
        $website = Website::create([
            'user_id' => $admin->id,
            'name' => 'Demo',
            'domain' => 'demo-site.local',
            'scan_path' => base_path('demo-site'),
            'url' => 'https://example.com',
            'frequency' => 'daily',
        ]);

        // Scan cepat agar ada data riwayat
        $scan = app(\App\Services\Scanner\ScanOrchestrator::class)->run($website, 'file');

        $pages = [
            ['/dashboard' => false], // alias — gunakan route asli di bawah
        ];

        $this->actingAs($admin);

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('websites.index'))->assertOk();
        $this->get(route('websites.create'))->assertOk();
        $this->get(route('websites.show', $website))->assertOk();
        $this->get(route('websites.edit', $website))->assertOk();
        $this->get(route('scans.index'))->assertOk();
        $this->get(route('scans.show', $scan))->assertOk();
        $this->get(route('scans.show', ['scan' => $scan, 'filter_files' => 'suspicious']))->assertOk();
        $this->get(route('rules.index'))->assertOk();
        $this->get(route('rules.create'))->assertOk();
        $this->get(route('events.index'))->assertOk();
        $this->get(route('quarantine.index'))->assertOk();
        $this->get(route('quarantine.index', ['status' => 'all']))->assertOk();
        $this->get(route('settings.index'))->assertOk();
        $this->get(route('settings.index', ['tab' => 'profile']))->assertOk();
        $this->get(route('settings.index', ['tab' => 'security']))->assertOk();

        // Guest pages
        $this->post('/logout');
        $this->get(route('register'))->assertOk();
        $this->get(route('password.request'))->assertOk();
    }
}
