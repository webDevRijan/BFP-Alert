<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('report_ai_evidence_results')) {
            return;
        }

        Schema::create('report_ai_evidence_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_ai_assessment_id')
                ->constrained('report_ai_assessments')
                ->cascadeOnDelete();
            $table->foreignId('report_media_id')
                ->constrained('report_media')
                ->cascadeOnDelete();

            $table->string('status', 30)->default('completed');
            $table->decimal('fire_confidence', 5, 4)->default(0);
            $table->decimal('smoke_confidence', 5, 4)->default(0);
            $table->decimal('max_detection_confidence', 5, 4)->default(0);
            $table->unsignedSmallInteger('detection_count')->default(0);

            $table->unsignedInteger('image_width')->nullable();
            $table->unsignedInteger('image_height')->nullable();
            $table->unsignedInteger('inference_time_ms')->nullable();

            $table->json('detections')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->unique(
                ['report_ai_assessment_id', 'report_media_id'],
                'report_ai_evidence_unique'
            );
            $table->index(['report_media_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_ai_evidence_results');
    }
};
