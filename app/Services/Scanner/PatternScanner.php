<?php

namespace App\Services\Scanner;

use App\Models\DetectionRule;
use App\Models\Scan;
use App\Models\ScanFile;
use App\Models\Threat;

/**
 * Custom Rule Engine — ekspresi reguler mirip YARA.
 * Setiap rule berisi beberapa pattern; bila SEMUA pattern pada satu rule
 * cocok dalam satu file, file ditandai sesuai severity rule.
 */
class PatternScanner
{
    /**
     * Daftar fungsi PHP berisiko + skor konteksnya.
     */
    public const RISKY_FUNCTIONS = [
        ['pattern' => '/\beval\s*\(/i', 'name' => 'eval()', 'score' => 18],
        ['pattern' => '/\bassert\s*\(/i', 'name' => 'assert()', 'score' => 10],
        ['pattern' => '/\bbase64_decode\s*\(/i', 'name' => 'base64_decode()', 'score' => 8],
        ['pattern' => '/\bgzinflate\s*\(/i', 'name' => 'gzinflate()', 'score' => 10],
        ['pattern' => '/\bgzuncompress\s*\(/i', 'name' => 'gzuncompress()', 'score' => 10],
        ['pattern' => '/\bstr_rot13\s*\(/i', 'name' => 'str_rot13()', 'score' => 7],
        ['pattern' => '/\bshell_exec\s*\(/i', 'name' => 'shell_exec()', 'score' => 12],
        ['pattern' => '/\bsystem\s*\(/i', 'name' => 'system()', 'score' => 12],
        ['pattern' => '/\bpassthru\s*\(/i', 'name' => 'passthru()', 'score' => 12],
        ['pattern' => '/\bexec\s*\(/i', 'name' => 'exec()', 'score' => 9],
        ['pattern' => '/\bproc_open\s*\(/i', 'name' => 'proc_open()', 'score' => 13],
        ['pattern' => '/\bpopen\s*\(/i', 'name' => 'popen()', 'score' => 12],
        ['pattern' => '/\bpcntl_exec\s*\(/i', 'name' => 'pcntl_exec()', 'score' => 14],
        ['pattern' => '/preg_replace\s*\(\s*[\'"].*\/e[\'"]/i', 'name' => 'preg_replace /e', 'score' => 15],
        ['pattern' => '/\bcreate_function\s*\(/i', 'name' => 'create_function()', 'score' => 12],
        ['pattern' => '/\binclude\s*\(\s*\$|\binclude_once\s*\(\s*\$|\brequire\s*\(\s*\$|\brequire_once\s*\(\s*\$/i', 'name' => 'dynamic include', 'score' => 11],
        ['pattern' => '/file_put_contents\s*\([^)]*\$_(POST|GET|REQUEST)/is', 'name' => 'file_put_contents + input', 'score' => 20],
        ['pattern' => '/\bmove_uploaded_file\s*\(/i', 'name' => 'move_uploaded_file()', 'score' => 5],
        ['pattern' => '/\bchmod\s*\(\s*[^,]+,\s*0?777/i', 'name' => 'chmod 777', 'score' => 6],
        ['pattern' => '/\bcurl_exec\s*\(/i', 'name' => 'curl_exec()', 'score' => 4],
        ['pattern' => '/\bmail\s*\(/i', 'name' => 'mail()', 'score' => 3],
    ];

    /**
     * Kombinasi webshell klasik: executor + decoder + input superglobal.
     */
    public const WEBSHELL_TRIPLES = [
        'eval + base64_decode + $_POST/GET/REQUEST' => [
            '/\beval\s*\(/i',
            '/\bbase64_decode\s*\(/i',
            '/\$_(POST|GET|REQUEST|COOKIE)\s*\[/i',
        ],
        'eval + gzinflate + input' => [
            '/\beval\s*\(/i',
            '/\b(gzinflate|gzuncompress|str_rot13)\s*\(/i',
            '/\$_(POST|GET|REQUEST|COOKIE)\s*\[/i',
        ],
        'assert + input + code execution' => [
            '/\bassert\s*\(/i',
            '/\$_(POST|GET|REQUEST|COOKIE)\s*\[/i',
            '/(system|shell_exec|passthru|exec|popen|proc_open)\s*\(/i',
        ],
    ];

    /**
     * Signature webshell yang sudah dikenal (nama file / isi khas).
     */
    public const KNOWN_SIGNATURES = [
        ['pattern' => '/c(99|100)|r57shell|wso|b374k|WSO\s*2\.|FilesMan|x0roboT|mini.?shell|alfa.?shell|b374k/i', 'name' => 'Known webshell family (c99/r57/WSO/b374k/Alfa)', 'severity' => 'critical', 'score' => 30],
        ['pattern' => '/<title>.*(shell|cmd|hacked|backdoor).*<\/title>/iU', 'name' => 'Webshell-like HTML title', 'severity' => 'critical', 'score' => 25],
        ['pattern' => '/(passthru|shell_exec|system)\s*\(\s*\$_(POST|GET|REQUEST)\s*\[[^\]]+\]\s*\)/i', 'name' => 'Direct command execution from user input', 'severity' => 'critical', 'score' => 30],
        ['pattern' => '/\$\w+\s*=\s*str_replace\s*\([^;]+;\s*@?\$\w+\(\$\w+/is', 'name' => 'Obfuscated variable function call', 'severity' => 'high', 'score' => 20],
        ['pattern' => '/\\$\w+\s*=\s*[\'"](?:e|v|a|l|EvAl)[\'"]\s*\.\s*[\'"][^\'"]+[\'"]\s*;/i', 'name' => 'String-concatenated function call', 'severity' => 'high', 'score' => 18],
        ['pattern' => '/\\$\w+\s*\(\s*\\$\w+\s*\)/', 'name' => 'Variable function call $f($x)', 'severity' => 'medium', 'score' => 10],
        ['pattern' => '/\b(eval|base64_decode)\s*\(\s*(\'|"|)(?:[A-Za-z0-9+\/=]{200,})/i', 'name' => 'Long encoded payload in eval/base64_decode', 'severity' => 'critical', 'score' => 28],
        ['pattern' => '/chr\s*\(\s*\d+\s*\)\s*\.\s*chr\s*\(\s*\d+\s*\)/i', 'name' => 'chr() string obfuscation', 'severity' => 'high', 'score' => 16],
        ['pattern' => '/\b(document\.write|eval)\s*\(\s*atob\s*\(/i', 'name' => 'JavaScript base64 obfuscation (atob)', 'severity' => 'high', 'score' => 18],
        ['pattern' => '/\\x[0-9a-f]{2}(\\x[0-9a-f]{2}){20,}/i', 'name' => 'Hex-encoded payload', 'severity' => 'high', 'score' => 18],
        ['pattern' => '/CryptoLoot|CoinHive|coinhive\.com|minero|deepMiner|jsecoin/i', 'name' => 'Cryptominer script', 'severity' => 'high', 'score' => 22],
        ['pattern' => '/window\.location\s*=\s*[\'"]https?:\/\/(?!([^\/]*\.)?__DOMAIN__)/i', 'name' => 'JavaScript forced redirect', 'severity' => 'high', 'score' => 16],
        ['pattern' => '/<iframe\s[^>]*(width\s*=\s*["\']?(0|1)[^>]*height\s*=\s*["\']?(0|1))|<iframe[^>]+style=[\'"][^\'"]*display\s*:\s*none/i', 'name' => 'Hidden iframe (1x0 / display:none)', 'severity' => 'high', 'score' => 18],
        ['pattern' => '/php:\/\/input|php:\/\/filter.*resource=/i', 'name' => 'php:// stream wrapper usage', 'severity' => 'high', 'score' => 15],
        ['pattern' => '/\(mail\s*\(.{0,200}\$_(POST|GET|REQUEST)|mass\s?mail|bomb.?mail/i', 'name' => 'Spam mailer / mass mail injection', 'severity' => 'high', 'score' => 20],
        ['pattern' => '/AutoDump|sqlmap|Dosyer|symlink|bacot|kragen|indoxploit|wanleak|ghost.?hunter/i', 'name' => 'Known hacker tool signature', 'severity' => 'critical', 'score' => 28],
    ];

    /**
     * Ekstensi file yang discan.
     */
    public const SCAN_EXTENSIONS = [
        'php', 'php3', 'php4', 'php5', 'php7', 'phtml', 'inc', 'js', 'html', 'htm',
        'htaccess', 'cgi', 'pl', 'py', 'sh', 'txt', 'htpasswd', 'sql', 'zip', 'rar', 'gz',
    ];

    /**
     * Direktori upload yang wajib dicurigai bila berisi file executable PHP.
     */
    public const UPLOAD_DIR_PATTERN = '#/(uploads|upload|files|media|assets|cache|tmp|temp|wp-content/uploads)/#i';

    public function scanFileContent(string $path, string $content): array
    {
        $threats = [];
        $risk = 0;
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION)) ?: basename($path);
        $isPhpLike = in_array($ext, ['php', 'php3', 'php4', 'php5', 'php7', 'phtml', 'inc']) || basename($path) === '.htaccess';

        // 1. Signature webshell yang sudah dikenal
        foreach (self::KNOWN_SIGNATURES as $sig) {
            if ($this->firstMatch($content, $sig['pattern'], $line)) {
                $risk += $sig['score'];
                $threats[] = [
                    'engine' => 'pattern',
                    'threat_type' => $sig['name'],
                    'severity' => $sig['severity'],
                    'signature' => $sig['name'],
                    'description' => 'Signature dikenali pada '.basename($path),
                    'file_path' => $path,
                    'line' => $line,
                    'match_snippet' => $this->snippet($content, $line),
                ];
            }
        }

        // 2. Kombinasi webshell (eval + decoder + input)
        $matchedFunctions = [];
        foreach (self::RISKY_FUNCTIONS as $fn) {
            if ($this->firstMatch($content, $fn['pattern'], $line)) {
                $matchedFunctions[] = $fn['name'];
            }
        }
        foreach (self::WEBSHELL_TRIPLES as $label => $patterns) {
            $all = true;
            foreach ($patterns as $p) {
                if (! preg_match($p, $content)) {
                    $all = false;
                    break;
                }
            }
            if ($all) {
                $this->firstMatch($content, '/\beval\s*\(|\bassert\s*\(/i', $line);
                $risk += 22;
                $threats[] = [
                    'engine' => 'pattern',
                    'threat_type' => 'Possible Webshell',
                    'severity' => 'critical',
                    'signature' => $label,
                    'description' => 'Kombinasi fungsi berbahaya ditemukan: '.implode(', ', $matchedFunctions ?: ['executor', 'decoder', 'input']).' — pola khas webshell.',
                    'file_path' => $path,
                    'line' => $line,
                    'match_snippet' => $this->snippet($content, $line),
                ];
                break; // satu temuan webshell cukup
            }
        }

        // 3. Fungsi berisiko (kontekstual, bukan otomatis malware)
        $fnThreats = [];
        foreach (self::RISKY_FUNCTIONS as $fn) {
            if ($this->firstMatch($content, $fn['pattern'], $line)) {
                $risk += $fn['score'];
                $fnThreats[] = [
                    'engine' => 'pattern',
                    'threat_type' => 'Suspicious Function',
                    'severity' => $fn['score'] >= 12 ? 'high' : ($fn['score'] >= 7 ? 'medium' : 'low'),
                    'signature' => $fn['name'],
                    'description' => 'Fungsi PHP berisiko digunakan: '.$fn['name'],
                    'file_path' => $path,
                    'line' => $line,
                    'match_snippet' => $this->snippet($content, $line),
                ];
            }
        }

        // Context analysis: fungsi berisiko di file non-PHP (mis. .js memanggil eval)
        $threats = array_merge($threats, $fnThreats);

        // 4. Rule kustom dari database (YARA-style)
        foreach (DetectionRule::where('enabled', true)->get() as $rule) {
            $types = $rule->typeList();
            if ($types && ! in_array('.'.$ext, $types) && ! in_array($ext, $types)) {
                continue;
            }
            $all = true;
            foreach ($rule->patternList() as $pattern) {
                if (@preg_match($pattern, '') === false) {
                    continue 2; // pattern regex tidak valid — lewati rule
                }
                if (! preg_match($pattern, $content)) {
                    $all = false;
                    break;
                }
            }
            if ($all && $rule->patternList() !== []) {
                $this->firstMatch($content, $rule->patternList()[0], $line);
                $risk += Threat::severityWeight($rule->severity);
                $threats[] = [
                    'engine' => 'rule',
                    'threat_type' => 'Custom Rule: '.$rule->name,
                    'severity' => $rule->severity,
                    'signature' => $rule->name.' ['.$rule->category.']',
                    'description' => $rule->description ?: 'Rule kustom cocok pada file ini.',
                    'file_path' => $path,
                    'line' => $line,
                    'match_snippet' => $this->snippet($content, $line),
                ];
            }
        }

        // 5. PHP executable di direktori upload = sangat mencurigakan
        if ($isPhpLike && preg_match(self::UPLOAD_DIR_PATTERN, $path)) {
            $risk += 18;
            $threats[] = [
                'engine' => 'pattern',
                'threat_type' => 'New Suspicious File Location',
                'severity' => 'high',
                'signature' => 'PHP in upload dir',
                'description' => 'File PHP executable ditemukan di dalam direktori upload — lokasi khas backdoor.',
                'file_path' => $path,
                'line' => null,
                'match_snippet' => null,
            ];
        }

        return ['risk' => min(100, $risk), 'threats' => $threats, 'is_php' => $isPhpLike];
    }

    private function firstMatch(string $content, string $pattern, ?int &$line = null): bool
    {
        if (@preg_match($pattern, $content, $m, PREG_OFFSET_CAPTURE) && ! empty($m[0])) {
            $line = substr_count(substr($content, 0, $m[0][1]), "\n") + 1;

            return true;
        }

        return false;
    }

    private function snippet(string $content, ?int $line, int $context = 1): ?string
    {
        if ($line === null) {
            return null;
        }
        $lines = explode("\n", $content);
        $from = max(0, $line - 1 - $context + 1);
        $to = min(count($lines), $line + $context);
        $out = [];
        for ($i = $from; $i < $to; $i++) {
            $out[] = (($i + 1) === $line ? '> ' : '  ').mb_substr($lines[$i] ?? '', 0, 160);
        }

        return mb_substr(implode("\n", $out), 0, 900);
    }
}
