<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  if (Schema::hasTable('incident_assignments')) return;
  Schema::create('incident_assignments', function (Blueprint $table) {
   $table->id(); $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
   $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
   $table->unsignedBigInteger('station_id')->nullable()->index(); $table->unsignedBigInteger('assigned_by')->nullable()->index();
   $table->string('role_on_incident',80)->nullable(); $table->string('status',30)->default('assigned');
   $table->timestamp('assigned_at'); $table->timestamp('accepted_at')->nullable(); $table->timestamp('departed_at')->nullable();
   $table->timestamp('arrived_at')->nullable(); $table->timestamp('released_at')->nullable(); $table->text('notes')->nullable();
   $table->timestamps(); $table->index(['incident_id','released_at']); $table->index(['user_id','released_at']);
  });
 }
 public function down(): void { Schema::dropIfExists('incident_assignments'); }
};
