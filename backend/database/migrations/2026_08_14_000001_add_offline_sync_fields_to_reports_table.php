<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->uuid('client_submission_id')->nullable()->unique();
            $table->timestamp('offline_created_at')->nullable()->index();
            $table->timestamp('synced_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropUnique(['client_submission_id']);
            $table->dropIndex(['offline_created_at']);
            $table->dropIndex(['synced_at']);
            $table->dropColumn([
                'client_submission_id',
                'offline_created_at',
                'synced_at',
            ]);
        });
    }
};
