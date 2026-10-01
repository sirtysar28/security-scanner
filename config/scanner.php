<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Website Security Scanner
    |--------------------------------------------------------------------------
    */

    // Email tujuan notifikasi global selain pemilik website (null = nonaktif)
    'notify_email' => env('SCANNER_NOTIFY_EMAIL'),

    // Google Safe Browsing API key (opsional, untuk blacklist check)
    'safebrowsing_key' => env('SAFEBROWSING_API_KEY'),
];
