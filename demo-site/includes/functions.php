<?php
// Fungsi wajar — pemakaian curl untuk cek API publik adalah hal normal.
function render_page(string $title, string $body): string
{
    return "<!doctype html><html lang=\"id\"><head><meta charset=\"utf-8\"><title>".htmlspecialchars($title)."</title></head><body>{$body}</body></html>";
}

function fetch_json(string $url): ?array
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $res = curl_exec($ch);
    curl_close($ch);

    return $res ? json_decode($res, true) : null;
}
