<?php

namespace App\Services\Scanner;

/**
 * Result Analyzer — menghitung Website Security Score 0-100
 * dan klasifikasi risiko:
 *  0-20 SAFE | 21-40 LOW | 41-60 MEDIUM | 61-80 HIGH | 81-100 CRITICAL
 */
class RiskAnalyzer
{
    /**
     * @param  array  $threats  daftar threat ['severity' => ...]
     * @param  array  $integrity  ['modified' => n, 'new' => n, 'removed' => n]
     * @param  array  $urlResult  hasil UrlScanner (jika ada)
     */
    public static function analyze(array $threats, array $integrity = [], ?array $urlResult = null): array
    {
        $breakdown = [
            'malware' => 0,
            'integrity' => 0,
            'suspicious' => 0,
            'headers' => 0,
            'blacklist' => 0,
            'ssl' => 0,
        ];

        // 1. Malware & suspicious functions
        $counts = ['critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0, 'info' => 0];
        foreach ($threats as $t) {
            $sev = $t['severity'] ?? 'info';
            $counts[$sev] = ($counts[$sev] ?? 0) + 1;
        }

        $breakdown['malware'] = min(40,
            $counts['critical'] * 20 + $counts['high'] * 10 + $counts['medium'] * 4 + $counts['low'] * 1);
        $breakdown['suspicious'] = min(15, $counts['medium'] * 3 + $counts['low']);
        $breakdown['integrity'] = min(20,
            ($integrity['modified'] ?? 0) * 4 + ($integrity['new'] ?? 0) * 5 + ($integrity['removed'] ?? 0) * 2);

        // 2. URL layer
        if ($urlResult !== null) {
            $missing = 0;
            foreach ($urlResult['headers'] ?? [] as $h) {
                if (empty($h['present'])) {
                    $missing++;
                }
            }
            $breakdown['headers'] = min(8, $missing * 1.5);
            if (($urlResult['blacklisted'] ?? false) === true) {
                $breakdown['blacklist'] = 20;
            }
            $ssl = $urlResult['ssl'] ?? null;
            if ($ssl && empty($ssl['valid'])) {
                $breakdown['ssl'] = 6;
            }
        }

        $total = (int) round(array_sum($breakdown));
        $total = max(0, min(100, $total));

        return [
            'score' => $total,
            'risk_level' => \App\Models\Scan::riskLevelFromScore($total),
            'breakdown' => $breakdown,
        ];
    }
}
