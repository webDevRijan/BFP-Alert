<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmergencyResponse extends Model
{
    use HasFactory;

    protected $fillable = [
        'intent',
        'language',
        'trigger_phrases',
        'response',
        'actions',
        'priority',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'trigger_phrases' => 'array',
            'actions' => 'array',
            'priority' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
