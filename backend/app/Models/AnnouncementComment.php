<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnnouncementComment extends Model
{
    protected $table = 'announcement_comments';

    protected $fillable = [
        'announcement_id', 'user_id', 'parent_id', 'text',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'updated_at' => 'datetime'];
    }

    public function announcement(): BelongsTo { return $this->belongsTo(Announcement::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function parent(): BelongsTo { return $this->belongsTo(self::class, 'parent_id'); }
    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->oldest('created_at');
    }
    public function likes(): HasMany
    {
        return $this->hasMany(AnnouncementCommentLike::class);
    }
}
