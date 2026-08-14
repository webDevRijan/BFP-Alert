<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Announcement extends Model
{
    protected $fillable = [
        'user_id', 'title', 'content', 'image',
        'status', 'priority', 'likes_count',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'updated_at' => 'datetime'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function comments(): HasMany { return $this->hasMany(AnnouncementComment::class); }
    public function topLevelComments(): HasMany
    {
        return $this->hasMany(AnnouncementComment::class)->whereNull('parent_id');
    }
    public function likes(): HasMany { return $this->hasMany(AnnouncementLike::class); }
}
