<?php

namespace App\Console\Commands;

use App\Models\Report;
use App\Models\ReportAiAssessment;
use App\Services\AiAssessmentService;
use Illuminate\Console\Command;

class BackfillAiAssessments extends Command
{
    protected $signature = 'ai:backfill-report-assessments
        {--limit=0 : Maximum number of operational reports to backfill; 0 means all}
        {--state-only : Create the assessment state but do not synchronously run YOLO}';

    protected $description = 'Create AI assessment states for reports that existed before Sprint 1.';

    public function handle(AiAssessmentService $service): int
    {
        $query = Report::query()
            ->operational()
            ->whereDoesntHave('aiAssessments')
            ->with('media')
            ->oldest('id');

        $limit = max(0, (int) $this->option('limit'));
        if ($limit > 0) {
            $query->limit($limit);
        }

        $reports = $query->get();

        if ($reports->isEmpty()) {
            $this->info('No pre-existing reports need AI assessment backfill.');
            return self::SUCCESS;
        }

        $this->info("Backfilling {$reports->count()} report(s)...");

        $bar = $this->output->createProgressBar($reports->count());
        $bar->start();

        foreach ($reports as $report) {
            $assessment = $service->queueForReport(
                $report,
                requestedBy: null,
                force: false,
                trigger: 'migration_backfill',
            );

            if (
                !$this->option('state-only')
                && $assessment->status === ReportAiAssessment::STATUS_QUEUED
            ) {
                // CLI backfill can analyze synchronously so existing reports
                // receive real results without requiring a queue worker.
                $service->process($assessment->id);
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info('AI assessment backfill complete.');

        return self::SUCCESS;
    }
}
