<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Services\CaptchaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create([
            'password' => 'Password#123',
            'role' => 'user',
        ]);
    }

    public function test_halaman_login_menampilkan_captcha_dan_intip_password(): void
    {
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('name="captcha"', false)
            ->assertSee('data-toggle-password', false)
            ->assertSee('Lupa password?');
    }

    public function test_endpoin_captcha_mengembalikan_png(): void
    {
        $this->get('/captcha-image')
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_login_ditolak_saat_captcha_salah(): void
    {
        $this->post('/login', [
            'email' => $this->user->email,
            'password' => 'Password#123',
            'captcha' => 'XXXXX',
        ])->assertSessionHasErrors('captcha');

        $this->assertGuest();
    }

    public function test_login_ditolak_saat_password_salah(): void
    {
        $code = CaptchaService::generate();

        $this->post('/login', [
            'email' => $this->user->email,
            'password' => 'password-salah',
            'captcha' => $code,
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_sukses_dengan_captcha_benar(): void
    {
        $code = CaptchaService::generate();

        $this->post('/login', [
            'email' => $this->user->email,
            'password' => 'Password#123',
            'captcha' => $code,
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($this->user);
    }

    public function test_captcha_tidak_bisa_dipakai_ulang(): void
    {
        $code = CaptchaService::generate();

        $this->post('/login', [
            'email' => $this->user->email,
            'password' => 'Password#123',
            'captcha' => $code,
        ]);
        $this->post('/logout');

        $this->post('/login', [
            'email' => $this->user->email,
            'password' => 'Password#123',
            'captcha' => $code,
        ])->assertSessionHasErrors('captcha');

        $this->assertGuest();
    }

    public function test_lupa_password_mengirim_tautan_reset(): void
    {
        Notification::fake();
        $code = CaptchaService::generate();

        $this->post('/forgot-password', [
            'email' => $this->user->email,
            'captcha' => $code,
        ])->assertSessionHas('status');

        Notification::assertSentTo($this->user, ResetPasswordNotification::class);
    }

    public function test_reset_password_berhasil_dengan_token_valid(): void
    {
        Notification::fake();
        $code = CaptchaService::generate();
        $this->post('/forgot-password', [
            'email' => $this->user->email,
            'captcha' => $code,
        ]);

        Notification::assertSentTo($this->user, ResetPasswordNotification::class, function ($notification) {
            $token = $notification->token;

            // Buka form reset + kirim password baru
            $this->get(route('password.reset', ['token' => $token, 'email' => $this->user->email]))
                ->assertStatus(200);

            $code2 = \App\Services\CaptchaService::generate();
            $this->post('/reset-password', [
                'token' => $token,
                'email' => $this->user->email,
                'password' => 'PasswordBaru#9',
                'password_confirmation' => 'PasswordBaru#9',
                'captcha' => $code2,
            ])->assertRedirect(route('login'))->assertSessionHas('status');

            return true;
        });
    }
}
