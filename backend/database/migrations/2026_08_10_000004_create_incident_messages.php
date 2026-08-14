<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incident_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained()->cascadeOnDelete();
            // Identity is snapshotted below; retain the operational record if
            // the sender account is ever removed for technical reasons.
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('message');
            $table->string('sender_name_snapshot');
            $table->string('sender_role_snapshot', 80);
            $table->string('sender_rank_snapshot', 80)->nullable();
            $table->string('sender_position_snapshot', 120)->nullable();
            $table->unsignedBigInteger('sender_station_id_snapshot')->nullable();
            $table->boolean('is_system_message')->default(false);
            $table->timestamps();
            $table->index(['incident_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_messages');
    }
};
