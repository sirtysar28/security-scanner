<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Website;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---------- Akun ----------
        $admin = User::updateOrCreate(
            ['email' => 'admin@wss.local'],
            ['name' => 'Administrator', 'password' => 'Admin#2026', 'role' => 'admin', 'is_active' => true],
        );

        User::updateOrCreate(
            ['email' => 'user@wss.local'],
            ['name' => 'Security Analyst', 'password' => 'User#2026', 'role' => 'user', 'is_active' => true],
        );

        // ---------- Detection rules bawaan ----------
        $this->call(DetectionRuleSeeder::class);

        // ---------- Website demo ----------
        $demoPath = base_path('demo-site');
        if (is_dir($demoPath)) {
            Website::updateOrCreate(
                ['domain' => 'demo-site.local'],
                [
                    'user_id' => $admin->id,
                    'name' => 'Demo Website (uji scanner)',
                    'scan_path' => $demoPath,
                    'url' => 'https://example.com',
                    'frequency' => 'manual',
                    'status' => 'active',
                ],
            );
        }

        $this->command?->info('Seeder selesai. Login admin: admin@wss.local / Admin#2026');
    }
}
