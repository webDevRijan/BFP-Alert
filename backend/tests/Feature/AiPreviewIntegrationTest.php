<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\ReportAiAssessment;
use App\Models\ReportAiEvidenceResult;
use App\Models\ReportMedia;
use App\Services\AiAssessmentService;
use App\Services\RealtimeService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class AiPreviewIntegrationTest extends TestCase
{
    private const PREVIEW_URL =
        'https://bfp-alert-ai-academic-1lsh6svjl-webdevrijans-projects.vercel.app';

    #[Group('preview-integration')]
    public function test_preview_analysis_persists_assessment_and_image_results(): void
    {
        if (getenv('AI_PREVIEW_INTEGRATION_TEST_ENABLED') !== 'true') {
            $this->markTestSkipped(
                'Set the explicit Preview integration-test opt-in to run this test.',
            );
        }

        $this->assertSafeRuntimeConfiguration();

        $connectionName = config('database.default');
        $storageDirectory = 'ai-preview-integration/'.Str::uuid();
        $storageFaked = false;

        try {
            Storage::fake('local');
            $storageFaked = true;
            Bus::fake();
            Queue::fake();
            Event::fake();
            Http::globalOptions(['allow_redirects' => false]);

            $realtime = Mockery::mock(RealtimeService::class);
            $realtime->shouldReceive('dispatch')->zeroOrMoreTimes();
            $this->app->instance(RealtimeService::class, $realtime);

            if (Artisan::call('migrate:fresh', ['--force' => true]) !== 0) {
                $this->fail('The isolated in-memory test database could not be migrated.');
            }

            $report = Report::query()->create([
                'reference_number' => 'AI-PREVIEW-'.Str::upper(Str::random(12)),
                'source' => 'ai_preview_test',
                'reporter_name' => 'Synthetic AI Preview Test',
                'title' => 'Synthetic image assessment test',
                'incident_type' => 'fire',
                'description' => 'Synthetic test images for AI integration verification.',
                'severity_reported' => 'medium',
                'people_at_risk' => false,
                'verification_status' => Report::STATUS_PENDING,
                'submitted_at' => now(),
            ]);

            $media = collect();

            foreach ([1, 2] as $index) {
                $path = "{$storageDirectory}/synthetic-{$index}.jpg";
                $contents = $this->syntheticJpeg($index);

                Storage::disk('local')->put($path, $contents);

                $media->push(ReportMedia::query()->create([
                    'report_id' => $report->id,
                    'media_type' => 'image',
                    'path' => $path,
                    'mime_type' => 'image/jpeg',
                    'size_bytes' => strlen($contents),
                    'original_name' => "synthetic-{$index}.jpg",
                ]));
            }

            $assessment = ReportAiAssessment::query()->create([
                'report_id' => $report->id,
                'status' => ReportAiAssessment::STATUS_QUEUED,
                'is_current' => true,
                'trigger' => 'preview_integration_test',
                'model_name' => config('ai.model.name'),
                'model_version' => config('ai.model.version'),
                'model_license' => config('ai.model.license'),
                'model_source' => config('ai.model.source'),
                'evidence_count' => $media->count(),
            ]);

            app(AiAssessmentService::class)->process($assessment->id);

            $assessment->refresh()->load('evidenceResults');
            $this->assertSame(
                ReportAiAssessment::STATUS_COMPLETED,
                $assessment->status,
                'The Preview inference should complete successfully.',
            );
            $this->assertCount($media->count(), $assessment->evidenceResults);
            $this->assertSame(
                array_fill(0, $media->count(), 'completed'),
                $assessment->evidenceResults->pluck('status')->all(),
                'Every synthetic image should have a completed inference result.',
            );

            $expectedMediaIds = $media
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->sort()
                ->values()
                ->all();
            $actualMediaIds = $assessment->evidenceResults
                ->pluck('report_media_id')
                ->map(fn ($id): int => (int) $id)
                ->sort()
                ->values()
                ->all();

            $this->assertSame(
                $expectedMediaIds,
                $actualMediaIds,
                'Every synthetic image result should link to its original media row.',
            );
            $this->assertSame(
                $media->count(),
                ReportAiEvidenceResult::query()
                    ->where('report_ai_assessment_id', $assessment->id)
                    ->distinct('report_media_id')
                    ->count('report_media_id'),
            );

            Bus::assertNothingDispatched();
            Queue::assertNothingPushed();
        } finally {
            if ($storageFaked) {
                Storage::disk('local')->deleteDirectory($storageDirectory);
            }
            DB::disconnect($connectionName);
        }
    }

    private function assertSafeRuntimeConfiguration(): void
    {
        if (
            !app()->environment('testing')
            || config('ai.preview_integration_test_enabled') !== true
        ) {
            $this->fail('Laravel testing environment and Preview integration opt-in are required.');
        }

        if (
            getenv('AI_SERVICE_URL') !== self::PREVIEW_URL
            || config('ai.url') !== self::PREVIEW_URL
        ) {
            $this->fail('AI_SERVICE_URL must exactly match the approved Preview URL.');
        }

        $bypass = config('ai.vercel_protection_bypass');
        if (
            !is_string($bypass)
            || trim($bypass) === ''
            || !is_string(getenv('AI_VERCEL_PROTECTION_BYPASS'))
            || trim((string) getenv('AI_VERCEL_PROTECTION_BYPASS')) === ''
        ) {
            $this->fail('The separate Preview Deployment Protection credential is required.');
        }

        $aiServiceKey = getenv('AI_SERVICE_KEY');
        if (
            !is_string($aiServiceKey)
            || trim($aiServiceKey) === ''
            || !is_string(config('ai.key'))
            || trim(config('ai.key')) === ''
        ) {
            $this->fail('The Preview AI application key is required.');
        }

        if (config('ai.enabled') !== true) {
            $this->fail('The AI service must be enabled for this integration test.');
        }

        $connectionName = config('database.default');
        $connection = config("database.connections.{$connectionName}");

        if (
            $connectionName !== 'sqlite'
            || !is_array($connection)
            || ($connection['driver'] ?? null) !== 'sqlite'
            || ($connection['database'] ?? null) !== ':memory:'
            || filled($connection['url'] ?? null)
            || (is_string(getenv('DB_URL')) && trim((string) getenv('DB_URL')) !== '')
            || DB::getDefaultConnection() !== 'sqlite'
        ) {
            $this->fail('Only the default SQLite :memory: database without DB_URL is allowed.');
        }

        if (
            config('filesystems.default') !== 'local'
            || config('filesystems.report_media_disk') !== 'local'
            || config('filesystems.disks.local.driver') !== 'local'
        ) {
            $this->fail('Both default and report-media storage must use the local disk.');
        }
    }

    private function syntheticJpeg(int $variant): string
    {
        $image = imagecreatetruecolor(320, 240);
        if ($image === false) {
            $this->fail('Unable to allocate a synthetic test image.');
        }

        $background = imagecolorallocate($image, 35, 45, 55);
        $foreground = imagecolorallocate(
            $image,
            $variant === 1 ? 240 : 230,
            $variant === 1 ? 100 : 120,
            20,
        );
        imagefill($image, 0, 0, $background);
        imagefilledellipse($image, 160, 120, 180, 140, $foreground);

        ob_start();
        try {
            $encoded = imagejpeg($image, null, 85);
            $contents = ob_get_contents();
        } finally {
            ob_end_clean();
            imagedestroy($image);
        }

        if (!$encoded || !is_string($contents)) {
            $this->fail('Unable to encode a synthetic test image.');
        }

        return $contents;
    }
}
