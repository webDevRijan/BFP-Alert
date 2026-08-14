<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  if (Schema::hasTable('report_media')) return;
  Schema::create('report_media', function (Blueprint $table) {
   $table->id(); $table->foreignId('report_id')->constrained('reports')->cascadeOnDelete();
   $table->string('media_type',20); $table->string('path',500); $table->string('mime_type',120)->nullable();
   $table->unsignedBigInteger('size_bytes')->nullable(); $table->string('original_name')->nullable(); $table->timestamps();
  });
 }
 public function down(): void { Schema::dropIfExists('report_media'); }
};
