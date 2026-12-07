<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class SettingController extends Controller
{
    public function index(Request $request)
    {
        return view('settings.index', [
            'user' => $request->user(),
            'tab' => $request->input('tab', 'appearance'),
        ]);
    }

    /** Upload logo & favicon kustom (tersimpan di storage/app/public/branding). */
    public function updateAppearance(Request $request)
    {
        $data = $request->validate([
            'app_name' => ['nullable', 'string', 'max:60'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg,webp', 'max:2048'],
            'favicon' => ['nullable', 'image', 'mimes:png,ico,jpg,jpeg,svg,webp', 'max:1024'],
            'pwa_theme_color' => ['nullable', 'string', 'max:9'],
            'app_footer_url' => ['nullable', 'string', 'max:255'],
            'app_powered_by' => ['nullable', 'string', 'max:120'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_favicon' => ['nullable', 'boolean'],
        ], [
            'logo.image' => 'Logo harus berupa gambar (PNG/JPG/SVG/WEBP).',
            'favicon.image' => 'Favicon harus berupa gambar (PNG/ICO/SVG).',
        ]);

        if ($data['app_name'] ?? null) {
            Setting::set('app_name', $data['app_name']);
        }

        // Footer laporan PDF: link domain & powered by (kosong = kembali ke default)
        Setting::set('app_footer_url', trim((string) ($data['app_footer_url'] ?? '')));
        Setting::set('app_powered_by', trim((string) ($data['app_powered_by'] ?? '')));

        if ($request->boolean('remove_logo')) {
            $this->deleteFile(Setting::get('app_logo'));
            Setting::set('app_logo', null);
        }
        if ($request->boolean('remove_favicon')) {
            $this->deleteFile(Setting::get('app_favicon'));
            Setting::set('app_favicon', null);
        }

        if ($request->hasFile('logo')) {
            $this->deleteFile(Setting::get('app_logo'));
            Setting::set('app_logo', $request->file('logo')->store('branding', 'public'));
        }
        if ($request->hasFile('favicon')) {
            $this->deleteFile(Setting::get('app_favicon'));
            Setting::set('app_favicon', $request->file('favicon')->store('branding', 'public'));
        }
        if (($data['pwa_theme_color'] ?? null) !== null && $data['pwa_theme_color'] !== '') {
            Setting::set('pwa_theme_color', $data['pwa_theme_color']);
        }

        return back()->with('success', 'Tampilan aplikasi berhasil diperbarui.');
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,'.$request->user()->id],
        ]);

        $request->user()->update($data);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.current_password' => 'Password saat ini salah.',
        ]);

        $request->user()->update(['password' => $data['password']]);

        return back()->with('success', 'Password berhasil diubah.');
    }

    private function deleteFile(?string $path): void
    {
        if ($path) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
        }
    }
}
