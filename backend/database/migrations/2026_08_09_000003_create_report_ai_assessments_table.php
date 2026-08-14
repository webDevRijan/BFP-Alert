<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('report_ai_assessments')) {
            return;
        }

        Schema::create('report_ai_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')
                ->constrained('reports')
                ->cascadeOnDelete();

            $table->string('status', 40)->index();
            $table->boolean('is_current')->default(true)->index();
            $table->string('trigger', 40)->default('automatic');

            $table->unsignedBigInteger('requested_by')->nullable()->index();

            $table->string('model_name')->nullable();
            $table->string('model_version', 80)->nullable();
            $table->string('model_license', 80)->nullable();
            $table->string('model_source', 500)->nullable();

            $table->decimal('confidence_threshold', 5, 4)->nullable();
            $table->decimal('overall_confidence', 5, 4)->nullable();
            $table->decimal('fire_confidence', 5, 4)->nullable();
            $table->decimal('smoke_confidence', 5, 4)->nullable();

            $table->string('suggested_priority', 20)->nullable();
            $table->unsignedSmallInteger('evidence_count')->default(0);
            $table->unsignedSmallInteger('positive_evidence_count')->default(0);

            $table->json('reasons')->nullable();
            $table->text('analysis_summary')->nullable();
            $table->json('metadata')->nullable();

            $table->string('error_code', 100)->nullable();
            $table->text('error_message')->nullable();

            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedInteger('processing_time_ms')->nullable();
            $table->timestamps();

            // $table->index(['report_id', 'is_current']);
            // $table->index(['is_current', 'status', 'created_at']);
            // $table->index(['suggested_priority', 'overall_confidence']);
            $table->index(
    ['report_id', 'is_current'],
    'rai_report_current_idx'
);

$table->index(
    ['is_current', 'status', 'created_at'],
    'rai_current_status_created_idx'
);

$table->index(
    ['suggested_priority', 'overall_confidence'],
    'rai_priority_confidence_idx'
);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_ai_assessments');
    }
};
