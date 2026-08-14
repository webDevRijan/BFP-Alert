<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  if (Schema::hasTable('incident_status_histories')) return;
  Schema::create('incident_status_histories', function (Blueprint $table) {
   $table->id(); $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
   $table->string('status',40); $table->string('title'); $table->text('description')->nullable();
   $table->unsignedBigInteger('changed_by')->nullable()->index(); $table->json('metadata')->nullable();
   $table->timestamp('occurred_at'); $table->index(['incident_id','occurred_at']);
  });
 }
 public function down(): void { Schema::dropIfExists('incident_status_histories'); }
};
