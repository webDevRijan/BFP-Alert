<?php

namespace App\Jobs;

use App\Services\AiAssessmentService;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AnalyzeReportEvidence
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly int $assessmentId,
    ) {
    }

    public function handle(AiAssessmentService $service): void
    {
        $service->process($this->assessmentId);
    }
}
