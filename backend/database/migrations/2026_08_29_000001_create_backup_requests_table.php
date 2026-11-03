<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backup_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requesting_station_id')->constrained('stations')->cascadeOnDelete();
            $table->foreignId('requesting_admin_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('requested_station_id')->constrained('stations')->cascadeOnDelete();
            $table->text('reason');
            $table->string('requested_personnel')->nullable();
            $table->string('requested_resources')->nullable();
            $table->string('status')->default('pending');
            $table->timestamp('requested_at')->useCurrent();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('rejected_by')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_requests');
    }
};
