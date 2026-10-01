<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Website extends Model
{
    public const FREQUENCIES = [
        'manual' => 'Manual saja',
        '5min' => 'Setiap 5 menit',
        'hourly' => 'Setiap jam',
        '6hours' => 'Setiap 6 jam',
        'daily' => 'Harian',
        'weekly' => 'Mingguan',
    ];

    protected $fillable = [
        'user_id', 'name', 'domain', 'scan_path', 'url', 'frequency',
        'enable_file_scan', 'enable_clamav', 'enable_yara', 'enable_integrity', 'enable_url_scan',
        'score', 'risk_level', 'last_scan_at', 'status',
    ];

    protected function casts(): array
    {
        return [
            'enable_file_scan' => 'boolean',
            'enable_clamav' => 'boolean',
            'enable_yara' => 'boolean',
            'enable_integrity' => 'boolean',
            'enable_url_scan' => 'boolean',
            'last_scan_at' => 'datetime',
        ];
    }

    public function scans(): HasMany
    {
        return $this->hasMany(Scan::class);
    }

    public function latestScan()
    {
        return $this->hasOne(Scan::class)->latestOfMany();
    }

    public function integrities(): HasMany
    {
        return $this->hasMany(FileIntegrity::class);
    }

    public function events()
    {
        return $this->hasMany(SecurityEvent::class);
    }

    public function isDueForScan(): bool
    {
        if ($this->status !== 'active' || $this->frequency === 'manual') {
            return false;
        }

        $intervals = [
            '5min' => 5,
            'hourly' => 60,
            '6hours' => 360,
            'daily' => 1440,
            'weekly' => 10080,
        ];

        if (! isset($intervals[$this->frequency])) {
            return false;
        }

        return $this->last_scan_at === null
            || $this->last_scan_at->diffInMinutes(now()) >= $intervals[$this->frequency];
    }
}
