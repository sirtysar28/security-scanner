<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\CaptchaService;
use Illuminate\Http\Response;

class CaptchaController extends Controller
{
    /** Generate kode baru lalu render gambar PNG. */
    public function show(): Response
    {
        $code = CaptchaService::generate();
        $png = CaptchaService::render($code);

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }
}
