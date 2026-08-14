<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('announcement_comment_likes')) return;

        Schema::create('announcement_comment_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_comment_id')
                ->constrained('announcement_comments')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->unique(
                ['announcement_comment_id', 'user_id'],
                'announcement_comment_like_unique'
            );
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_comment_likes');
    }
};
