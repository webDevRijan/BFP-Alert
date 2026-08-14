<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('announcement_comments', 'parent_id')) return;

        Schema::table('announcement_comments', function (Blueprint $table) {
            $table->foreignId('parent_id')
                ->nullable()
                ->after('user_id')
                ->constrained('announcement_comments')
                ->cascadeOnDelete();

            $table->index(
                ['announcement_id', 'parent_id', 'created_at'],
                'announcement_comments_thread_index'
            );
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('announcement_comments', 'parent_id')) return;

        Schema::table('announcement_comments', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
            $table->dropIndex('announcement_comments_thread_index');
            $table->dropColumn('parent_id');
        });
    }
};
