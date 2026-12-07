<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuarantinedFile extends Model
{
    public const STATUS = [
        'quarantined' => ['label' => 'Dikarantina', 'class' => 'bg-purple-500/15 text-purple-400 border-purple-500/30'],
        'restored' => ['label' => 'Dipulihkan', 'class' => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30'],
        'deleted' => ['label' => 'Dihapus', 'class' => 'bg-red-500/15 text-red-400 border-red-500/30'],
    ];

    protected $fillable = [
        'website_id', 'threat_id', 'user_id',
        'original_path', 'quarantine_path', 'file_hash', 'file_size',
        'severity', 'reason', 'note', 'status',
        'quarantined_at', 'restored_at', 'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'quarantined_at' => 'datetime',
            'restored_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    public function threat(): BelongsTo
    {
        return $this->belongsTo(Threat::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sizeLabel(): string
    {
        $bytes = $this->file_size;
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1).' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }

    public function badge(): array
    {
        return self::STATUS[$this->status] ?? ['label' => strtoupper($this->status), 'class' => 'bg-slate-500/15 text-slate-400 border-slate-500/30'];
    }
}
