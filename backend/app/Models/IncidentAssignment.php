<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidentAssignment extends Model
{
    protected $fillable = [
        'incident_id','user_id','station_id','assigned_by','role_on_incident',
        'status','assigned_at','accepted_at','departed_at','arrived_at','released_at','notes',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at'=>'datetime','accepted_at'=>'datetime','departed_at'=>'datetime',
            'arrived_at'=>'datetime','released_at'=>'datetime',
        ];
    }

    public function incident(): BelongsTo { return $this->belongsTo(Incident::class); }
    public function personnel(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function station(): BelongsTo { return $this->belongsTo(Station::class); }
    public function assigner(): BelongsTo { return $this->belongsTo(User::class, 'assigned_by'); }
}
