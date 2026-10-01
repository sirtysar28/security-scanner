<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Services\CaptchaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    public function requestForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'captcha' => ['required', 'string'],
        ], [
            'captcha.required' => 'Captcha wajib diisi.',
        ]);

        if (! CaptchaService::verify($data['captcha'])) {
            return back()->withErrors(['captcha' => 'Captcha salah, silakan coba lagi.']);
        }

        $user = User::where('email', $data['email'])->first();

        // Selalu tampilkan sukses agar email tidak bisa di-enumerate
        if ($user) {
            $token = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => $token, 'created_at' => now()]
            );
            $user->notify(new ResetPasswordNotification($token, $user->email));
        }

        return back()->with('status', 'Jika email terdaftar, tautan reset password telah dikirim. Periksa kotak masuk Anda.');
    }

    public function resetForm(string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => request('email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::min(8)],
            'captcha' => ['required', 'string'],
        ], [
            'captcha.required' => 'Captcha wajib diisi.',
        ]);

        if (! CaptchaService::verify($data['captcha'])) {
            return back()->withErrors(['captcha' => 'Captcha salah, silakan coba lagi.']);
        }

        $row = DB::table('password_reset_tokens')
            ->where('email', $data['email'])
            ->where('token', $data['token'])
            ->first();

        if (! $row || now()->diffInMinutes($row->created_at) > 60) {
            return back()->withErrors(['email' => 'Token reset tidak valid atau kedaluwarsa.']);
        }

        $user = User::where('email', $data['email'])->firstOrFail();
        $user->update(['password' => $data['password']]);
        DB::table('password_reset_tokens')->where('email', $data['email'])->delete();

        return redirect()->route('login')->with('status', 'Password berhasil diubah. Silakan login dengan password baru.');
    }
}
