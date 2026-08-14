<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnnouncementCommentLike extends Model
{
    protected $fillable = ['announcement_comment_id', 'user_id'];

    public function comment(): BelongsTo
    {
        return $this->belongsTo(AnnouncementComment::class, 'announcement_comment_id');
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
