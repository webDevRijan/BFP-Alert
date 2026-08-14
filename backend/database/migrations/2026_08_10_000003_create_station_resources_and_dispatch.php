<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fire_trucks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('station_id')->constrained()->cascadeOnDelete();
            $table->string('unit_code', 80);
            $table->string('name');
            $table->string('type', 80)->default('fire_engine');
            $table->string('status', 30)->default('available')->index();
            $table->unsignedInteger('water_capacity_liters')->nullable();
            $table->timestamp('last_inspected_at')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['station_id', 'unit_code']);
        });

        Schema::create('station_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('station_id')->constrained()->cascadeOnDelete();
            $table->string('category', 80);
            $table->string('name');
            $table->unsignedInteger('quantity_total')->default(0);
            $table->unsignedInteger('quantity_available')->default(0);
            $table->string('condition_status', 30)->default('serviceable');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['station_id', 'category', 'name']);
        });

        Schema::create('incident_station_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained()->cascadeOnDelete();
            $table->foreignId('station_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('assigned_by')->nullable()->index();
            $table->string('assignment_type', 40)->default('primary');
            $table->string('status', 30)->default('assigned')->index();
            $table->timestamp('assigned_at');
            $table->timestamp('accepted_at')->nullable();
            $table->unsignedBigInteger('accepted_by')->nullable()->index();
            $table->timestamp('declined_at')->nullable();
            $table->unsignedBigInteger('declined_by')->nullable()->index();
            $table->text('decline_reason')->nullable();
            $table->json('truck_ids')->nullable();
            $table->json('personnel_ids')->nullable();
            $table->unsignedBigInteger('commander_id')->nullable()->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['incident_id', 'station_id']);
        });

        Schema::create('dispatch_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained()->cascadeOnDelete();
            $table->foreignId('station_id')->constrained()->cascadeOnDelete();
            $table->decimal('score', 6, 2);
            $table->decimal('distance_km', 8, 2)->nullable();
            $table->unsignedInteger('estimated_eta_minutes')->nullable();
            $table->json('factors');
            $table->json('readiness_snapshot');
            $table->string('advisor_version', 40)->default('rules-v1');
            $table->timestamp('generated_at');
            $table->unsignedBigInteger('generated_by')->nullable()->index();
            $table->timestamps();
            $table->index(['incident_id', 'score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispatch_recommendations');
        Schema::dropIfExists('incident_station_assignments');
        Schema::dropIfExists('station_resources');
        Schema::dropIfExists('fire_trucks');
    }
};
