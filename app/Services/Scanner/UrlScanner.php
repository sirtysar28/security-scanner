<?php

namespace App\Services\Scanner;

use Illuminate\Support\Facades\Http;

/**
 * Website URL Scanner: HTTP response, security headers, redirect chain,
 * SSL certificate, DNS, dan blacklist (opsional via Google Safe Browsing).
 */
class UrlScanner
{
    public const RECOMMENDED_HEADERS = [
        'content-security-policy' => [
            'label' => 'Content-Security-Policy',
            'weight' => 3,
            'fix' => "Tambahkan header: Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'",
        ],
        'x-frame-options' => [
            'label' => 'X-Frame-Options',
            'weight' => 2,
            'fix' => 'Tambahkan header: X-Frame-Options: SAMEORIGIN (atau frame-ancestors pada CSP)',
        ],
        'x-content-type-options' => [
            'label' => 'X-Content-Type-Options',
            'weight' => 2,
            'fix' => 'Tambahkan header: X-Content-Type-Options: nosniff',
        ],
        'strict-transport-security' => [
            'label' => 'Strict-Transport-Security',
            'weight' => 2,
            'fix' => 'Aktifkan HTTPS lalu tambahkan: Strict-Transport-Security: max-age=31536000; includeSubDomains',
        ],
        'referrer-policy' => [
            'label' => 'Referrer-Policy',
            'weight' => 1,
            'fix' => 'Tambahkan header: Referrer-Policy: strict-origin-when-cross-origin',
        ],
        'permissions-policy' => [
            'label' => 'Permissions-Policy',
            'weight' => 1,
            'fix' => 'Tambahkan header: Permissions-Policy: camera=(), microphone=(), geolocation=()',
        ],
    ];

    public function scan(string $url): array
    {
        $result = [
            'reachable' => false,
            'https' => false,
            'http_status' => null,
            'redirect_chain' => [],
            'headers' => [],
            'ssl' => null,
            'dns_resolves' => false,
            'dns_ip' => null,
            'blacklisted' => null,
            'load_time_ms' => null,
            'errors' => [],
        ];

        // DNS
        try {
            $host = parse_url($url, PHP_URL_HOST) ?? $url;
            $ip = gethostbyname($host);
            $result['dns_resolves'] = ($ip !== $host);
            $result['dns_ip'] = $result['dns_resolves'] ? $ip : null;
        } catch (\Throwable $e) {
            $result['errors'][] = 'DNS lookup gagal: '.$e->getMessage();
        }

        // SSL Certificate
        $result['ssl'] = $this->checkSsl($url);

        // HTTP
        $start = microtime(true);
        try {
            $response = Http::timeout(20)->withHeaders([
                'User-Agent' => 'WebsiteSecurityScanner/1.0 (+security-scan)',
            ])->get($url);
            $result['reachable'] = true;
            $result['http_status'] = $response->status();
            $result['https'] = str_starts_with(strtolower($url), 'https://');
            $result['load_time_ms'] = (int) ((microtime(true) - $start) * 1000);
            if ($redirectUrl = $response->handlerStats()['redirect_url'] ?? null) {
                $result['redirect_chain'][] = (string) $redirectUrl;
            }

            foreach (self::RECOMMENDED_HEADERS as $key => $meta) {
                $present = $response->hasHeader($key);
                $value = $response->header($key);
                $result['headers'][$key] = [
                    'label' => $meta['label'],
                    'present' => $present,
                    'value' => $present ? mb_substr($value, 0, 200) : null,
                    'fix' => $meta['fix'],
                ];
            }
        } catch (\Throwable $e) {
            $result['errors'][] = 'HTTP request gagal: '.$e->getMessage();
        }

        // Redirect mencurigakan (ke domain berbeda > 2 kali)
        if (count($result['redirect_chain']) > 2) {
            $result['errors'][] = 'Redirect chain panjang terdeteksi ('.count($result['redirect_chain']).' redirect)';
        }

        // Google Safe Browsing (opsional, butuh API key di .env: SAFEBROWSING_API_KEY)
        $result['blacklisted'] = $this->checkBlacklist($url);

        return $result;
    }

    public function checkSsl(string $url): ?array
    {
        if (! str_starts_with(strtolower($url), 'https://')) {
            return ['valid' => false, 'reason' => 'Tidak menggunakan HTTPS'];
        }

        $host = parse_url($url, PHP_URL_HOST);
        $port = parse_url($url, PHP_URL_PORT) ?: 443;

        $context = stream_context_create(['ssl' => ['capture_peer_cert' => true, 'verify_peer' => false, 'verify_peer_name' => false, 'timeout' => 10]]);
        try {
            $client = @stream_socket_client('ssl://'.$host.':'.$port, $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $context);
            if (! $client) {
                return ['valid' => false, 'reason' => 'Koneksi SSL gagal: '.($errstr ?: 'unknown')];
            }
            $params = stream_context_get_params($client);
            $cert = openssl_x509_parse($params['options']['ssl']['peer_certificate'] ?? '');
            fclose($client);

            if (! $cert) {
                return ['valid' => false, 'reason' => 'Sertifikat tidak dapat dibaca'];
            }

            $validTo = \DateTime::createFromFormat('U', (string) $cert['validTo_time_t']);
            $daysLeft = $validTo ? (int) (new \DateTime())->diff($validTo)->format('%r%a') : -1;

            return [
                'valid' => $daysLeft > 0,
                'issuer' => $cert['issuer']['organizationName'] ?? $cert['issuer']['CN'] ?? '-',
                'valid_to' => $validTo?->format('d M Y H:i'),
                'days_left' => $daysLeft,
                'reason' => $daysLeft <= 0 ? 'Sertifikat KEDALUWARSA' : ($daysLeft < 15 ? 'Sertifikat segera kedaluwarsa ('.$daysLeft.' hari)' : 'Sertifikat valid'),
            ];
        } catch (\Throwable $e) {
            return ['valid' => false, 'reason' => 'Gagal membaca sertifikat: '.$e->getMessage()];
        }
    }

    public function checkBlacklist(string $url): ?bool
    {
        $apiKey = config('scanner.safebrowsing_key');
        if (! $apiKey) {
            return null; // tidak dikonfigurasi
        }

        try {
            $response = Http::timeout(15)->post("https://safebrowsing.googleapis.com/v4/threatMatches:find?key={$apiKey}", [
                'client' => ['clientId' => 'wss', 'clientVersion' => '1.0'],
                'threatInfo' => [
                    'threatTypes' => ['MALWARE', 'SOCIAL_ENGINEERING', 'UNWANTED_SOFTWARE'],
                    'platformTypes' => ['ANY_PLATFORM'],
                    'threatEntryTypes' => ['URL'],
                    'threatEntries' => [['url' => $url]],
                ],
            ]);

            return $response->successful() ? $response->json('matches') !== null : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
