<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('incidents', function (Blueprint $table) {
   if (!Schema::hasColumn('incidents','incident_number')) $table->string('incident_number',50)->nullable()->unique();
   if (!Schema::hasColumn('incidents','title')) $table->string('title')->nullable();
   if (!Schema::hasColumn('incidents','incident_type')) $table->string('incident_type',40)->default('fire');
   if (!Schema::hasColumn('incidents','priority')) $table->string('priority',30)->default('medium');
   if (!Schema::hasColumn('incidents','severity')) $table->string('severity',30)->default('medium');
   if (!Schema::hasColumn('incidents','latitude')) $table->decimal('latitude',10,7)->nullable();
   if (!Schema::hasColumn('incidents','longitude')) $table->decimal('longitude',10,7)->nullable();
   if (!Schema::hasColumn('incidents','address')) $table->string('address',500)->nullable();
   if (!Schema::hasColumn('incidents','barangay')) $table->string('barangay',150)->nullable();
   if (!Schema::hasColumn('incidents','landmark')) $table->string('landmark',255)->nullable();
   if (!Schema::hasColumn('incidents','status')) $table->string('status',30)->default('verified')->index();
   if (!Schema::hasColumn('incidents','station_id')) $table->unsignedBigInteger('station_id')->nullable()->index();
   if (!Schema::hasColumn('incidents','commander_id')) $table->unsignedBigInteger('commander_id')->nullable()->index();
   if (!Schema::hasColumn('incidents','verified_by')) $table->unsignedBigInteger('verified_by')->nullable()->index();
   if (!Schema::hasColumn('incidents','verified_at')) $table->timestamp('verified_at')->nullable();
   if (!Schema::hasColumn('incidents','assigned_at')) $table->timestamp('assigned_at')->nullable();
   if (!Schema::hasColumn('incidents','responding_at')) $table->timestamp('responding_at')->nullable();
   if (!Schema::hasColumn('incidents','on_scene_at')) $table->timestamp('on_scene_at')->nullable();
   if (!Schema::hasColumn('incidents','contained_at')) $table->timestamp('contained_at')->nullable();
   if (!Schema::hasColumn('incidents','resolved_at')) $table->timestamp('resolved_at')->nullable();
   if (!Schema::hasColumn('incidents','cancelled_at')) $table->timestamp('cancelled_at')->nullable();
   if (!Schema::hasColumn('incidents','cancellation_reason')) $table->text('cancellation_reason')->nullable();
   if (!Schema::hasColumn('incidents','public_alert_approved_at')) $table->timestamp('public_alert_approved_at')->nullable();
   if (!Schema::hasColumn('incidents','public_alert_approved_by')) $table->unsignedBigInteger('public_alert_approved_by')->nullable()->index();
  });
 }
 public function down(): void {}
};
