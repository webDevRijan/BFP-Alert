<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FireSosAlert extends Model
{
    public const NEW = 'new';
    public const ACKNOWLEDGED = 'acknowledged';
    public const CLOSED = 'closed';
    public const REJECTED = 'rejected';

    protected $fillable = [
        'reference_number', 'citizen_id', 'request_id', 'location_choice',
        'report_id', 'claimed_by', 'claimed_at',
        'address', 'latitude', 'longitude', 'status', 'note',
        'acknowledged_by', 'acknowledged_at', 'closed_by', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'claimed_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function citizen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'citizen_id');
    }

    public function claimant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimed_by');
    }

    public function acknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
