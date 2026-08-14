<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('reports', function (Blueprint $table) {
   if (!Schema::hasColumn('reports','reference_number')) $table->string('reference_number',50)->nullable()->unique();
   if (!Schema::hasColumn('reports','reporter_user_id')) $table->unsignedBigInteger('reporter_user_id')->nullable()->index();
   if (!Schema::hasColumn('reports','source')) $table->string('source',40)->default('guest')->index();
   if (!Schema::hasColumn('reports','reporter_name')) $table->string('reporter_name')->nullable();
   if (!Schema::hasColumn('reports','reporter_phone')) $table->string('reporter_phone',40)->nullable();
   if (!Schema::hasColumn('reports','reporter_email')) $table->string('reporter_email')->nullable();
   if (!Schema::hasColumn('reports','title')) $table->string('title')->nullable();
   if (!Schema::hasColumn('reports','incident_type')) $table->string('incident_type',40)->default('fire')->index();
   if (!Schema::hasColumn('reports','description')) $table->text('description')->nullable();
   if (!Schema::hasColumn('reports','severity_reported')) $table->string('severity_reported',30)->default('medium');
   if (!Schema::hasColumn('reports','people_at_risk')) $table->boolean('people_at_risk')->default(false);
   if (!Schema::hasColumn('reports','people_at_risk_details')) $table->string('people_at_risk_details',500)->nullable();
   if (!Schema::hasColumn('reports','latitude')) $table->decimal('latitude',10,7)->nullable();
   if (!Schema::hasColumn('reports','longitude')) $table->decimal('longitude',10,7)->nullable();
   if (!Schema::hasColumn('reports','address')) $table->string('address',500)->nullable();
   if (!Schema::hasColumn('reports','barangay')) $table->string('barangay',150)->nullable()->index();
   if (!Schema::hasColumn('reports','landmark')) $table->string('landmark',255)->nullable();
   if (!Schema::hasColumn('reports','verification_status')) $table->string('verification_status',30)->default('pending')->index();
   if (!Schema::hasColumn('reports','reviewed_by')) $table->unsignedBigInteger('reviewed_by')->nullable()->index();
   if (!Schema::hasColumn('reports','reviewed_at')) $table->timestamp('reviewed_at')->nullable();
   if (!Schema::hasColumn('reports','verified_by')) $table->unsignedBigInteger('verified_by')->nullable()->index();
   if (!Schema::hasColumn('reports','verified_at')) $table->timestamp('verified_at')->nullable();
   if (!Schema::hasColumn('reports','rejection_reason')) $table->text('rejection_reason')->nullable();
   if (!Schema::hasColumn('reports','information_request')) $table->text('information_request')->nullable();
   if (!Schema::hasColumn('reports','additional_information')) $table->text('additional_information')->nullable();
   if (!Schema::hasColumn('reports','duplicate_of_report_id')) $table->unsignedBigInteger('duplicate_of_report_id')->nullable()->index();
   if (!Schema::hasColumn('reports','incident_id')) $table->unsignedBigInteger('incident_id')->nullable()->index();
   if (!Schema::hasColumn('reports','is_primary')) $table->boolean('is_primary')->default(false);
   if (!Schema::hasColumn('reports','submitted_at')) $table->timestamp('submitted_at')->nullable()->index();
   if (!Schema::hasColumn('reports','original_reported_at')) $table->timestamp('original_reported_at')->nullable();
   if (!Schema::hasColumn('reports','ip_address')) $table->string('ip_address',45)->nullable();
  });
 }
 public function down(): void {}
};
