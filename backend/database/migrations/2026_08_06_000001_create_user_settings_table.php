<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();

            $table->string('theme', 20)->default('light');
            $table->string('language', 10)->default('en');
            $table->boolean('larger_text')->default(false);
            $table->boolean('reduced_motion')->default(false);
            $table->boolean('compact_layout')->default(false);

            $table->boolean('email_notifications')->default(true);
            $table->boolean('push_notifications')->default(false);
            $table->boolean('sms_notifications')->default(false);
            $table->boolean('announcement_notifications')->default(true);
            $table->boolean('safety_reminders')->default(true);

            $table->boolean('report_status_notifications')->default(true);
            $table->boolean('nearby_incident_notifications')->default(true);
            $table->unsignedInteger('nearby_alert_radius_m')->default(1000);
            $table->boolean('share_location_on_report')->default(true);
            $table->boolean('use_current_location_while_open')->default(false);
            $table->string('saved_barangay')->nullable();

            $table->boolean('assignment_notifications')->default(true);
            $table->boolean('escalation_notifications')->default(true);
            $table->boolean('status_reminder_notifications')->default(true);
            $table->boolean('critical_alert_sound')->default(true);
            $table->boolean('show_assigned_incidents_first')->default(true);
            $table->string('default_incident_sort', 30)->default('priority');
            $table->string('default_map_view', 30)->default('street');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_settings');
    }
};
