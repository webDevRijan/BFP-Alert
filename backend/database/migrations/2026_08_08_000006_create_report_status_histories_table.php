<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  if (Schema::hasTable('report_status_histories')) return;
  Schema::create('report_status_histories', function (Blueprint $table) {
   $table->id(); $table->foreignId('report_id')->constrained('reports')->cascadeOnDelete();
   $table->string('status',40); $table->string('title'); $table->text('description')->nullable();
   $table->unsignedBigInteger('changed_by')->nullable()->index(); $table->json('metadata')->nullable();
   $table->timestamp('occurred_at'); $table->index(['report_id','occurred_at']);
  });
 }
 public function down(): void { Schema::dropIfExists('report_status_histories'); }
};
