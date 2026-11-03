<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barangay extends Model
{
    use HasFactory;

    protected $fillable = [
        'psgc_code',
        'name',
        'municipality_city',
        'municipality_psgc_code',
        'province',
        'primary_station_id',
        'centroid_latitude',
        'centroid_longitude',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'centroid_latitude' => 'float',
            'centroid_longitude' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function primaryStation(): BelongsTo
    {
        return $this->belongsTo(Station::class, 'primary_station_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'barangay_psgc_code', 'psgc_code');
    }
}
