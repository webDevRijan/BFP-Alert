<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Station extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'name', 'address', 'contact_number', 'latitude', 'longitude',
        'coverage_area', 'operating_status', 'is_active',
        'province', 'municipality_city', 'municipal_admin_id',
    ];

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float', 'is_active' => 'boolean'];
    }

    public function personnel(): HasMany { return $this->hasMany(User::class); }
    public function incidents(): HasMany { return $this->hasMany(Incident::class); }
    public function municipalAdmin(): BelongsTo { return $this->belongsTo(User::class, 'municipal_admin_id'); }
    public function fireTrucks(): HasMany { return $this->hasMany(FireTruck::class); }
    public function resources(): HasMany { return $this->hasMany(StationResource::class); }
    public function incidentAssignments(): HasMany { return $this->hasMany(IncidentStationAssignment::class); }
}
