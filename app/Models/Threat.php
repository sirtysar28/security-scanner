<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Threat extends Model
{
    public const SEVERITIES = ['info', 'low', 'medium', 'high', 'critical'];

    protected $fillable = [
        'scan_id', 'scan_file_id', 'website_id', 'engine', 'threat_type', 'severity',
        'signature', 'description', 'file_path', 'line', 'match_snippet', 'status', 'resolved_at',
    ];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function scan(): BelongsTo
    {
        return $this->belongsTo(Scan::class);
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(ScanFile::class, 'scan_file_id');
    }

    public static function severityWeight(string $severity): int
    {
        return match ($severity) {
            'critical' => 25,
            'high' => 15,
            'medium' => 8,
            'low' => 3,
            default => 1,
        };
    }
}
