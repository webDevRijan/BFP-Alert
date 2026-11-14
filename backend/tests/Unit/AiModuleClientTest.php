<?php

namespace Tests\Unit;

use App\Exceptions\AiModuleException;
use App\Models\Report;
use App\Models\ReportMedia;
use App\Services\AiModuleClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AiModuleClientTest extends TestCase
{
    private const PREVIEW_URL =
        'https://bfp-alert-ai-academic-1lsh6svjl-webdevrijans-projects.vercel.app';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ai.enabled' => true,
            'ai.url' => 'https://ai.example.test',
            'ai.key' => 'unit-test-ai-key',
            'ai.timeout' => 45,
            'ai.connect_timeout' => 5,
            'filesystems.report_media_disk' => 'local',
            'ai.preview_integration_test_enabled' => false,
            'ai.vercel_protection_bypass' => null,
        ]);

        Storage::fake('local');
    }

    public function test_it_sends_preview_bypass_header_to_health_and_analysis_when_all_guards_pass(): void
    {
        config([
            'ai.url' => self::PREVIEW_URL,
            'ai.preview_integration_test_enabled' => true,
            'ai.vercel_protection_bypass' => 'test-only-bypass-value',
        ]);
        $this->fakeAiServiceResponses();

        $this->exerciseHealthAndAnalysis();

        $this->assertTrue(
            $this->requestHasHeader('/health', 'x-vercel-protection-bypass'),
            'The guarded bypass header should be sent on the health request.',
        );
        $this->assertTrue(
            $this->requestHasHeader('/v1/analyze', 'x-vercel-protection-bypass'),
            'The guarded bypass header should be sent on the analysis request.',
        );
        $this->assertTrue(
            $this->requestHasHeader('/v1/analyze', 'X-BFP-AI-Key', 'unit-test-ai-key'),
            'The existing BFP AI key header should remain present.',
        );
        $this->assertTrue(
            $this->requestHasHeader('/v1/analyze', 'X-BFP-AI-Client', 'laravel'),
            'The existing BFP AI client header should remain present.',
        );
    }

    public function test_it_does_not_send_preview_bypass_header_when_opt_in_is_disabled(): void
    {
        config([
            'ai.url' => self::PREVIEW_URL,
            'ai.preview_integration_test_enabled' => false,
            'ai.vercel_protection_bypass' => 'test-only-bypass-value',
        ]);
        $this->fakeAiServiceResponses();

        $this->exerciseHealthAndAnalysis();

        $this->assertNoPreviewBypassHeader();
    }

    public function test_it_does_not_send_preview_bypass_header_outside_testing_environment(): void
    {
        config([
            'ai.url' => self::PREVIEW_URL,
            'ai.preview_integration_test_enabled' => true,
            'ai.vercel_protection_bypass' => 'test-only-bypass-value',
        ]);
        $this->app->detectEnvironment(fn () => 'production');
        $this->fakeAiServiceResponses();

        $this->exerciseHealthAndAnalysis();

        $this->assertNoPreviewBypassHeader();
    }

    public function test_it_does_not_send_preview_bypass_header_to_a_different_url(): void
    {
        config([
            'ai.url' => self::PREVIEW_URL.'.example.test',
            'ai.preview_integration_test_enabled' => true,
            'ai.vercel_protection_bypass' => 'test-only-bypass-value',
        ]);
        $this->fakeAiServiceResponses();

        $this->exerciseHealthAndAnalysis();

        $this->assertNoPreviewBypassHeader();
    }

    public function test_it_sends_five_prepared_images_in_one_authenticated_multipart_request(): void
    {
        $media = collect();

        for ($id = 1; $id <= 5; $id++) {
            $media->push($this->storeJpeg($id));
        }

        $payload = [
            'model' => [
                'name' => 'fire-smoke-yolov8n',
                'version' => '1.0.0',
                'source' => 'synthetic-test',
                'license' => 'test-only',
                'confidence_threshold' => 0.25,
            ],
            'overall' => [
                'visual_confidence' => 0.65,
                'fire_confidence' => 0.65,
                'smoke_confidence' => 0.10,
                'suggested_priority' => 'high',
                'positive_evidence_count' => 1,
                'reasons' => ['Synthetic test detection.'],
                'summary' => 'Synthetic test response.',
            ],
            'evidence' => array_map(
                fn (int $index): array => [
                    'index' => $index,
                    'status' => 'completed',
                ],
                range(0, 4),
            ),
        ];

        Http::fake([
            'https://ai.example.test/v1/analyze' => Http::response(
                $payload,
                200,
            ),
        ]);

        $report = new Report([
            'reference_number' => 'TEST-REPORT-001',
            'severity_reported' => 'high',
            'people_at_risk' => true,
        ]);

        $result = app(AiModuleClient::class)->analyze($report, $media);

        $this->assertSame($payload, $result);

        Http::assertSent(function (Request $request) {
            if (
                $request->method() !== 'POST'
                || $request->url() !== 'https://ai.example.test/v1/analyze'
                || !$request->isMultipart()
                || !$request->hasHeader('X-BFP-AI-Key', 'unit-test-ai-key')
                || !$request->hasHeader('X-BFP-AI-Client', 'laravel')
            ) {
                return false;
            }

            for ($id = 1; $id <= 5; $id++) {
                if (!$request->hasFile(
                    'images',
                    null,
                    "report-image-{$id}.jpg",
                )) {
                    return false;
                }
            }

            return true;
        });
    }

    public function test_it_rejects_more_than_five_images_without_sending_a_request(): void
    {
        Http::fake();

        $media = collect();

        for ($id = 1; $id <= 6; $id++) {
            $item = new ReportMedia();
            $item->setAttribute('id', $id);
            $media->push($item);
        }

        $report = new Report([
            'reference_number' => 'TEST-REPORT-002',
            'severity_reported' => 'medium',
            'people_at_risk' => false,
        ]);

        try {
            app(AiModuleClient::class)->analyze($report, $media);
            $this->fail('More than five images should be rejected.');
        } catch (AiModuleException $exception) {
            $this->assertSame('too_many_images', $exception->errorCode);
            $this->assertSame(422, $exception->httpStatus);
        }

        Http::assertNothingSent();
    }

    public function test_it_translates_ai_service_errors(): void
    {
        $media = collect([$this->storeJpeg(7)]);

        Http::fake([
            'https://ai.example.test/v1/analyze' => Http::response([
                'detail' => [
                    'code' => 'invalid_api_key',
                    'message' => 'The AI service key is invalid.',
                ],
            ], 401),
        ]);

        $report = new Report([
            'reference_number' => 'TEST-REPORT-003',
            'severity_reported' => 'medium',
            'people_at_risk' => false,
        ]);

        try {
            app(AiModuleClient::class)->analyze($report, $media);
            $this->fail('AI service errors should be translated.');
        } catch (AiModuleException $exception) {
            $this->assertSame('invalid_api_key', $exception->errorCode);
            $this->assertSame(401, $exception->httpStatus);
            $this->assertSame(
                'The AI service key is invalid.',
                $exception->getMessage(),
            );
        }

        Http::assertSent(fn (Request $request) =>
            $request->method() === 'POST'
            && $request->hasHeader('X-BFP-AI-Key', 'unit-test-ai-key')
        );
    }

    public function test_it_continues_analyzing_valid_images_when_one_image_cannot_be_prepared(): void
    {
        $first = $this->storeJpeg(20);

        $invalid = new ReportMedia([
            'path' => 'report-media/missing-image.jpg',
            'media_type' => 'image',
            'mime_type' => 'image/jpeg',
            'original_name' => 'missing-image.jpg',
        ]);
        $invalid->setAttribute('id', 21);

        $last = $this->storeJpeg(22);

        $media = collect([$first, $invalid, $last]);

        Http::fake([
            'https://ai.example.test/v1/analyze' => Http::response([
                'model' => [
                    'name' => 'fire-smoke-yolov8n',
                    'version' => '1.0.0',
                    'source' => 'synthetic-test',
                    'license' => 'test-only',
                    'confidence_threshold' => 0.25,
                ],
                'overall' => [
                    'visual_confidence' => 0.65,
                    'fire_confidence' => 0.65,
                    'smoke_confidence' => 0.10,
                    'suggested_priority' => 'high',
                    'positive_evidence_count' => 1,
                    'reasons' => ['Synthetic test detection.'],
                    'summary' => 'Partial image test response.',
                ],
                'evidence' => [
                    ['index' => 0, 'status' => 'completed', 'fire_confidence' => 0.4],
                    ['index' => 1, 'status' => 'completed', 'smoke_confidence' => 0.3],
                ],
            ], 200),
        ]);

        $report = new Report([
            'reference_number' => 'TEST-REPORT-PARTIAL',
            'severity_reported' => 'medium',
            'people_at_risk' => false,
        ]);

        $result = app(AiModuleClient::class)->analyze($report, $media);

        $this->assertSame(
            [0, 1, 2],
            array_column($result['evidence'], 'index'),
        );

        $this->assertSame(
            'failed',
            $result['evidence'][1]['status'],
        );
        $this->assertSame(0.4, $result['evidence'][0]['fire_confidence']);
        $this->assertSame(0.3, $result['evidence'][2]['smoke_confidence']);

        $this->assertNotEmpty(
            $result['evidence'][1]['error_message'],
        );

        Http::assertSent(function (Request $request) {
            return $request->method() === 'POST'
                && $request->hasFile('images', null, 'report-image-20.jpg')
                && $request->hasFile('images', null, 'report-image-22.jpg');
        });
    }
    public function test_it_stops_when_all_images_fail_preparation(): void
    {
        $media = collect();

        foreach ([30, 31] as $id) {
            $item = new ReportMedia([
                'path' => "report-media/missing-{$id}.jpg",
                'media_type' => 'image',
                'mime_type' => 'image/jpeg',
                'original_name' => "missing-{$id}.jpg",
            ]);

            $item->setAttribute('id', $id);
            $media->push($item);
        }

        Http::fake();

        $report = new Report([
            'reference_number' => 'TEST-REPORT-ALL-FAILED',
            'severity_reported' => 'medium',
            'people_at_risk' => false,
        ]);

        try {
            app(AiModuleClient::class)->analyze($report, $media);
            $this->fail('Analysis should stop when all images fail preparation.');
        } catch (AiModuleException $exception) {
            $this->assertSame('evidence_missing', $exception->errorCode);
            $this->assertSame(422, $exception->httpStatus);
        }

        Http::assertNothingSent();
    }

    public function test_it_rejects_malformed_ai_response_structures(): void
    {
        $media = $this->storeJpeg(40);
        $report = new Report([
            'reference_number' => 'TEST-REPORT-MALFORMED',
            'severity_reported' => 'medium',
            'people_at_risk' => false,
        ]);
        $validResponse = [
            'model' => [
                'name' => 'fire-smoke-yolov8n',
                'version' => '1.0.0',
                'source' => 'synthetic-test',
                'license' => 'test-only',
                'confidence_threshold' => 0.25,
            ],
            'overall' => [],
            'evidence' => [],
        ];
        $malformedResponses = [
            'missing model' => ['overall' => [], 'evidence' => []],
            'non-array model' => array_replace($validResponse, ['model' => 'invalid']),
            'non-array overall' => array_replace($validResponse, ['overall' => 'invalid']),
            'non-array evidence' => array_replace($validResponse, ['evidence' => 'invalid']),
            'non-array evidence item' => array_replace(
                $validResponse,
                ['evidence' => ['invalid']],
            ),
            'missing evidence index' => array_replace(
                $validResponse,
                ['evidence' => [['status' => 'completed']]],
            ),
            'non-integer evidence index' => array_replace(
                $validResponse,
                ['evidence' => [['index' => '0']]],
            ),
            'negative evidence index' => array_replace(
                $validResponse,
                ['evidence' => [['index' => -1]]],
            ),
            'out-of-range evidence index' => array_replace(
                $validResponse,
                ['evidence' => [['index' => 1]]],
            ),
            'duplicate evidence index' => array_replace(
                $validResponse,
                ['evidence' => [['index' => 0], ['index' => 0]]],
            ),
            'missing prepared image evidence' => array_replace(
                $validResponse,
                ['evidence' => []],
            ),
        ];

        foreach ($malformedResponses as $case => $payload) {
            Http::fake([
                'https://ai.example.test/v1/analyze' => Http::response($payload, 200),
            ]);

            try {
                app(AiModuleClient::class)->analyze($report, collect([$media]));
                $this->fail("Malformed response case [{$case}] should be rejected.");
            } catch (AiModuleException $exception) {
                $this->assertSame(
                    'invalid_ai_response',
                    $exception->errorCode,
                    "Malformed response case [{$case}] should use the invalid response code.",
                );
                $this->assertSame(
                    502,
                    $exception->httpStatus,
                    "Malformed response case [{$case}] should return HTTP 502.",
                );
            }
        }
    }

    private function exerciseHealthAndAnalysis(): void
    {
        app(AiModuleClient::class)->health(fresh: true);

        $report = new Report([
            'reference_number' => 'TEST-PREVIEW-REQUEST',
            'severity_reported' => 'medium',
            'people_at_risk' => false,
        ]);

        app(AiModuleClient::class)->analyze(
            $report,
            collect([$this->storeJpeg(90)]),
        );
    }

    private function fakeAiServiceResponses(): void
    {
        Http::fake(function (Request $request) {
            if (str_ends_with($request->url(), '/health')) {
                return Http::response([
                    'status' => 'ready',
                    'ready' => true,
                ], 200);
            }

            return Http::response([
                'model' => [
                    'name' => 'fire-smoke-yolov8n',
                    'version' => '1.0.0',
                    'source' => 'synthetic-test',
                    'license' => 'test-only',
                    'confidence_threshold' => 0.25,
                ],
                'overall' => [
                    'visual_confidence' => 0,
                    'fire_confidence' => 0,
                    'smoke_confidence' => 0,
                    'suggested_priority' => 'low',
                    'positive_evidence_count' => 0,
                    'reasons' => [],
                    'summary' => 'Synthetic test response.',
                ],
                'evidence' => [
                    ['index' => 0, 'status' => 'completed'],
                ],
            ], 200);
        });
    }

    private function assertNoPreviewBypassHeader(): void
    {
        $this->assertFalse(
            $this->requestHasHeader('/health', 'x-vercel-protection-bypass'),
            'The Vercel bypass header must be absent from health requests.',
        );
        $this->assertFalse(
            $this->requestHasHeader('/v1/analyze', 'x-vercel-protection-bypass'),
            'The Vercel bypass header must be absent from analysis requests.',
        );
    }

    private function requestHasHeader(
        string $path,
        string $header,
        ?string $value = null,
    ): bool {
        return Http::recorded()->contains(
            function (array $record) use ($path, $header, $value): bool {
                /** @var Request $request */
                $request = $record[0];

                return str_ends_with($request->url(), $path)
                    && $request->hasHeader($header, $value);
            },
        );
    }

    private function storeJpeg(int $id): ReportMedia
    {
        $image = imagecreatetruecolor(640, 480);

        $background = imagecolorallocate($image, 35, 45, 55);
        $foreground = imagecolorallocate($image, 240, 100, 20);

        imagefill($image, 0, 0, $background);
        imagefilledellipse(
            $image,
            320,
            240,
            280,
            220,
            $foreground,
        );

        ob_start();

        try {
            $encoded = imagejpeg($image, null, 90);
            $contents = ob_get_contents();
        } finally {
            ob_end_clean();
            imagedestroy($image);
        }

        $this->assertTrue($encoded);
        $this->assertIsString($contents);

        $path = "report-media/test-image-{$id}.jpg";

        Storage::disk('local')->put($path, $contents);

        $media = new ReportMedia([
            'path' => $path,
            'media_type' => 'image',
            'mime_type' => 'image/jpeg',
            'size_bytes' => strlen($contents),
            'original_name' => "original-{$id}.jpg",
        ]);

        $media->setAttribute('id', $id);

        return $media;
    }
}