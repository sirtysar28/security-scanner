<?php

namespace Tests\Feature;

// Smoke test: halaman utama kini dialihkan ke login (dashboard terproteksi)
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_halaman_utama_mengarahkan_ke_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_health_endpoint_hidup(): void
    {
        $this->get('/up')->assertStatus(200);
    }
}
