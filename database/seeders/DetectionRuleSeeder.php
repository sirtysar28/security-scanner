<?php

namespace Database\Seeders;

use App\Models\DetectionRule;
use Illuminate\Database\Seeder;

class DetectionRuleSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            [
                'name' => 'WSO Webshell', 'category' => 'webshell', 'severity' => 'critical',
                'patterns' => <<<'REGEX'
/\$auth_pass\s*=\s*["'].+["']/i
/ws/i
/\$default_action\s*=\s*['"]FilesMan['"]/i
REGEX,
                'file_types' => '.php,.phtml,.inc', 'description' => 'Signature keluarga webshell WSO 2.x',
            ],
            [
                'name' => 'c99 / r57 Shell', 'category' => 'webshell', 'severity' => 'critical',
                'patterns' => <<<'REGEX'
/c99shell|r57shell|b374k\s*=/i
/(safe_mode|open_basedir).*(c99|r57)/is
REGEX,
                'file_types' => '.php,.phtml', 'description' => 'Webshell klasik c99/r57',
            ],
            [
                'name' => 'WordPress wp-vcd Injection', 'category' => 'wordpress', 'severity' => 'critical',
                'patterns' => <<<'REGEX'
/wp_vcd\s*\(/i
/file_get_contents\(.+wp-tmp\.php/i
REGEX,
                'file_types' => '.php', 'description' => 'Malware wp-vcd yang menempel di functions.php tema WordPress',
            ],
            [
                'name' => 'Hidden Iframe Injection', 'category' => 'spam', 'severity' => 'high',
                'patterns' => <<<'REGEX'
/<iframe[^>]*(width\s*=\s*["']?0["']?|display\s*:\s*none)/i
/src\s*=\s*["']https?:\/\//i
REGEX,
                'file_types' => '.php,.html,.js', 'description' => 'Iframe tersembunyi untuk inject iklan/malware',
            ],
            [
                'name' => 'Cryptominer Injection', 'category' => 'cryptominer', 'severity' => 'high',
                'patterns' => <<<'REGEX'
/coinhive\.com|cryptoloot|minero\.cc|jsecoin/i
REGEX,
                'file_types' => '.php,.html,.js', 'description' => 'Skrip penambang kripto',
            ],
            [
                'name' => 'Laravel .env Dumper', 'category' => 'laravel', 'severity' => 'critical',
                'patterns' => <<<'REGEX'
/file_put_contents\(.+\.env/i
/(APP_KEY|DB_PASSWORD)/i
REGEX,
                'file_types' => '.php', 'description' => 'Backdoor yang membocorkan .env Laravel',
            ],
            [
                'name' => 'Mass Mailer / Spammer', 'category' => 'spam', 'severity' => 'high',
                'patterns' => <<<'REGEX'
/\bmail\s*\(.{0,120}\$_(POST|GET|REQUEST)/is
/(Bcc|Subject)\s*:/i
REGEX,
                'file_types' => '.php', 'description' => 'Skrip spam mailer',
            ],
            [
                'name' => 'SEO Spam Link Farm', 'category' => 'spam', 'severity' => 'medium',
                'patterns' => <<<'REGEX'
/<a\s+href\s*=\s*["']https?:\/\/[^"']+["'].>(casino|viagra|judi|bet|loan)/i
REGEX,
                'file_types' => '.php,.html,.js', 'description' => 'Injeksi link spam SEO',
            ],
        ];

        foreach ($rules as $rule) {
            DetectionRule::updateOrCreate(['name' => $rule['name']], $rule + ['enabled' => true]);
        }
    }
}
