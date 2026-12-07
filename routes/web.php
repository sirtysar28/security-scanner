<?php

use App\Http\Controllers\Auth\CaptchaController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DetectionRuleController;
use App\Http\Controllers\QuarantineController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\SecurityEventController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\WebsiteController;
use Illuminate\Support\Facades\Route;

// ---------- Guest (auth) ----------
Route::middleware('guest')->group(function () {
    Route::get('/captcha-image', [CaptchaController::class, 'show'])->name('captcha');
    Route::get('/captcha-refresh', [CaptchaController::class, 'show']);

    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);

    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

// ---------- Authenticated ----------
Route::middleware(['auth'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Websites + scanning
    Route::resource('websites', WebsiteController::class);
    Route::post('/websites/{website}/scan/{type?}', [WebsiteController::class, 'scanNow'])
        ->where('type', 'full|file|url')->name('websites.scan');
    Route::post('/websites/{website}/reset-baseline', [WebsiteController::class, 'resetBaseline'])->name('websites.reset-baseline');

    // Scans & threats
    Route::get('/scans', [ScanController::class, 'index'])->name('scans.index');
    Route::get('/scans/{scan}', [ScanController::class, 'show'])->name('scans.show');
    Route::get('/scans/{scan}/pdf', [ScanController::class, 'exportPdf'])->name('scans.pdf');
    Route::delete('/scans/{scan}', [ScanController::class, 'destroy'])->name('scans.destroy');
    Route::patch('/scans/{scan}/threats/{threat}', [ScanController::class, 'updateThreat'])->name('threats.update');

    // Quarantine (detect → review → quarantine → action)
    Route::get('/quarantine', [QuarantineController::class, 'index'])->name('quarantine.index');
    Route::post('/threats/{threat}/quarantine', [QuarantineController::class, 'quarantineThreat'])->name('threats.quarantine');
    Route::post('/quarantine/{item}/restore', [QuarantineController::class, 'restore'])->name('quarantine.restore');
    Route::delete('/quarantine/{item}', [QuarantineController::class, 'destroy'])->name('quarantine.destroy');

    // Detection rules (admin only)
    Route::middleware('can:admin')->group(function () {
        Route::get('/rules', [DetectionRuleController::class, 'index'])->name('rules.index');
        Route::get('/rules/create', [DetectionRuleController::class, 'create'])->name('rules.create');
        Route::post('/rules', [DetectionRuleController::class, 'store'])->name('rules.store');
        Route::get('/rules/{rule}/edit', [DetectionRuleController::class, 'edit'])->name('rules.edit');
        Route::put('/rules/{rule}', [DetectionRuleController::class, 'update'])->name('rules.update');
        Route::post('/rules/{rule}/toggle', [DetectionRuleController::class, 'toggle'])->name('rules.toggle');
        Route::delete('/rules/{rule}', [DetectionRuleController::class, 'destroy'])->name('rules.destroy');
    });

    // Security events
    Route::get('/events', [SecurityEventController::class, 'index'])->name('events.index');
    Route::post('/events/mark-read', [SecurityEventController::class, 'markAllRead'])->name('events.read');

    // Settings
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings/appearance', [SettingController::class, 'updateAppearance'])->name('settings.appearance');
    Route::post('/settings/profile', [SettingController::class, 'updateProfile'])->name('settings.profile');
    Route::post('/settings/password', [SettingController::class, 'updatePassword'])->name('settings.password');
});
