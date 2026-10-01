<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetectionRule extends Model
{
    public const CATEGORIES = [
        'webshell' => 'PHP Webshell',
        'obfuscation' => 'Obfuscated PHP',
        'backdoor' => 'Backdoor',
        'wordpress' => 'WordPress Malware',
        'laravel' => 'Laravel Malware',
        'javascript' => 'Suspicious JavaScript',
        'cryptominer' => 'Cryptominer',
        'redirect' => 'Redirect Malware',
        'spam' => 'Spam Injection',
        'general' => 'Umum',
    ];

    protected $fillable = [
        'name', 'category', 'patterns', 'severity', 'file_types', 'enabled', 'description',
    ];

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }

    public function patternList(): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", $this->patterns ?? ''))));
    }

    public function typeList(): array
    {
        return array_values(array_filter(array_map(
            fn ($t) => trim($t),
            explode(',', $this->file_types ?? '')
        )));
    }
}
