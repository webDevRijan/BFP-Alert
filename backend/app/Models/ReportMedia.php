<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportMedia extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_id',
        'media_type',
        'path',
        'mime_type',
        'size_bytes',
        'original_name',
    ];

    protected $hidden = [
        'path',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function aiEvidenceResults(): HasMany
    {
        return $this->hasMany(
            ReportAiEvidenceResult::class,
            'report_media_id',
        );
    }
}
