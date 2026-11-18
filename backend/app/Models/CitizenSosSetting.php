<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CitizenSosSetting extends Model
{
    protected $fillable = [
        'user_id', 'default_address', 'default_latitude', 'default_longitude', 'intro_dismissed',
    ];

    protected function casts(): array
    {
        return [
            'default_latitude' => 'float',
            'default_longitude' => 'float',
            'intro_dismissed' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
