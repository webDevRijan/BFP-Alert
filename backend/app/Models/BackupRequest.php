<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BackupRequest extends Model
{
    protected $fillable = [
        'incident_id',
        'requesting_station_id',
        'requesting_admin_id',
        'requested_station_id',
        'reason',
        'requested_personnel',
        'requested_resources',
        'status',
        'requested_at',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function requestingStation(): BelongsTo
    {
        return $this->belongsTo(Station::class, 'requesting_station_id');
    }

    public function requestingAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requesting_admin_id');
    }

    public function requestedStation(): BelongsTo
    {
        return $this->belongsTo(Station::class, 'requested_station_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }
}
