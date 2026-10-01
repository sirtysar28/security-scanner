<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Scan extends Model
{
    public const RISK_LEVELS = [
        'safe' => ['label' => 'AMAN', 'color' => 'emerald', 'max' => 20],
        'low' => ['label' => 'RENDAH', 'color' => 'sky', 'max' => 40],
        'medium' => ['label' => 'SEDANG', 'color' => 'amber', 'max' => 60],
        'high' => ['label' => 'TINGGI', 'color' => 'orange', 'max' => 80],
        'critical' => ['label' => 'KRITIS', 'color' => 'red', 'max' => 100],
    ];

    protected $fillable = [
        'code', 'website_id', 'scan_type', 'status', 'trigger', 'score', 'risk_level',
        'summary', 'engines', 'files_scanned', 'threats_found',
        'started_at', 'completed_at', 'error_message',
    ];

    protected function casts(): array
    {
        return [
            'summary' => 'array',
            'engines' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(ScanFile::class);
    }

    public function threats(): HasMany
    {
        return $this->hasMany(Threat::class);
    }

    public static function generateCode(): string
    {
        return 'SCN-'.str_pad((string) (static::max('id') + 1), 6, '0', STR_PAD_LEFT);
    }

    public static function riskLevelFromScore(int $score): string
    {
        foreach (self::RISK_LEVELS as $key => $meta) {
            if ($score <= $meta['max']) {
                return $key;
            }
        }

        return 'critical';
    }

    public function durationLabel(): string
    {
        if (! $this->started_at || ! $this->completed_at) {
            return '-';
        }

        $seconds = $this->started_at->diffInSeconds($this->completed_at);

        return $seconds < 60 ? $seconds.' detik' : round($seconds / 60, 1).' menit';
    }
}
