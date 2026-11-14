<?php

namespace App\Services;

use App\Exceptions\AiModuleException;
use App\Models\Report;
use App\Models\ReportMedia;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class AiModuleClient
{
    private const HEALTH_CACHE_SECONDS = 30;
    private const MAX_IMAGES_PER_REQUEST = 5;
    private const APPROVED_PREVIEW_URL =
        'https://bfp-alert-ai-academic-1lsh6svjl-webdevrijans-projects.vercel.app';

    public function __construct(
        private readonly AiImagePreparer $imagePreparer,
    ) {
    }

    public function health(bool $fresh = false): array
    {
        if (!config('ai.enabled')) {
            return [
                'available' => false,
                'ready' => false,
                'message' => 'AI service is disabled in Laravel configuration.',
                'checked_at' => now()->toIso8601String(),
            ];
        }

        $cacheKey = $this->healthCacheKey();

        if ($fresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember(
            $cacheKey,
            now()->addSeconds(self::HEALTH_CACHE_SECONDS),
            fn (): array => $this->requestHealth(),
        );
    }

    private function requestHealth(): array
    {
        try {
            $response = Http::connectTimeout(config('ai.connect_timeout'))
                ->timeout(min(config('ai.timeout'), 15))
                ->withHeaders($this->headers())
                ->acceptJson()
                ->get(config('ai.url').'/health');

            if (!$response->successful()) {
                return [
                    'available' => false,
                    'ready' => false,
                    'message' => 'AI service returned HTTP '.$response->status().'.',
                    'checked_at' => now()->toIso8601String(),
                ];
            }

            return array_merge(
                [
                    'available' => true,
                    'checked_at' => now()->toIso8601String(),
                ],
                $response->json() ?: [],
            );
        } catch (Throwable $error) {
            report($error);

            return [
                'available' => false,
                'ready' => false,
                'message' => 'AI service is unreachable.',
                'checked_at' => now()->toIso8601String(),
            ];
        }
    }

    private function healthCacheKey(): string
    {
        return 'bfp_alert:ai_health:'.sha1((string) config('ai.url'));
    }

    public function analyze(Report $report, Collection $media): array
    {
        if (!config('ai.enabled')) {
            throw new AiModuleException(
                'AI service is disabled.',
                'service_disabled',
                503,
            );
        }

        $originalMedia = $media->values();

        if ($originalMedia->isEmpty()) {
            throw new AiModuleException(
                'No compatible image evidence was supplied.',
                'no_visual_evidence',
                422,
            );
        }

        if ($originalMedia->count() > self::MAX_IMAGES_PER_REQUEST) {
            throw new AiModuleException(
                'A maximum of five images may be analyzed in one request.',
                'too_many_images',
                422,
            );
        }

        $recoverablePreparationErrors = [
            'evidence_missing',
            'evidence_unreadable',
            'source_image_too_large',
            'unsupported_image',
            'image_dimensions_exceeded',
            'invalid_image',
            'image_compression_failed',
        ];

        $pending = Http::connectTimeout(config('ai.connect_timeout'))
            ->timeout(config('ai.timeout'))
            ->withHeaders($this->headers())
            ->acceptJson();

        $streams = [];
        $preparedOriginalIndexes = [];
        $preparationFailures = [];
        $firstPreparationError = null;

        try {
            foreach ($originalMedia as $originalIndex => $item) {
                /** @var ReportMedia $item */
                try {
                    $prepared = $this->imagePreparer->prepare($item);
                } catch (AiModuleException $error) {
                    if (!in_array(
                        $error->errorCode,
                        $recoverablePreparationErrors,
                        true,
                    )) {
                        throw $error;
                    }

                    $firstPreparationError ??= $error;

                    $preparationFailures[] = [
                        'index' => $originalIndex,
                        'status' => 'failed',
                        'error_message' => $error->getMessage(),
                    ];

                    continue;
                }

                $stream = $prepared['stream'];
                $streams[] = $stream;
                $preparedOriginalIndexes[] = $originalIndex;

                $pending = $pending->attach(
                    'images',
                    $stream,
                    $prepared['filename'],
                    ['Content-Type' => $prepared['mime_type']],
                );
            }

            if ($preparedOriginalIndexes === []) {
                throw $firstPreparationError ?? new AiModuleException(
                    'No report images could be prepared for AI analysis.',
                    'no_visual_evidence',
                    422,
                );
            }

            $response = $pending->post(config('ai.url').'/v1/analyze', [
                'reported_severity' => $report->severity_reported ?: 'medium',
                'people_at_risk' => $report->people_at_risk ? '1' : '0',
                'report_reference' => $report->reference_number,
            ]);
        } catch (ConnectionException $error) {
            throw new AiModuleException(
                'The AI service could not be reached.',
                'service_unavailable',
                503,
            );
        } finally {
            foreach ($streams as $stream) {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }

        if (!$response->successful()) {
            $detail = $response->json('detail');
            $code = 'ai_service_error';
            $message = 'AI analysis failed.';

            if (is_array($detail)) {
                $code = (string) ($detail['code'] ?? $code);
                $message = (string) ($detail['message'] ?? $message);
            } elseif (is_string($detail) && $detail !== '') {
                $message = $detail;
            } elseif ($response->json('message')) {
                $message = (string) $response->json('message');
            }

            throw new AiModuleException(
                $message,
                $code,
                $response->status(),
            );
        }

        $payload = $response->json();

        if (
            !is_array($payload)
            || !isset($payload['model'], $payload['overall'], $payload['evidence'])
            || !is_array($payload['model'])
            || !is_array($payload['overall'])
            || !is_array($payload['evidence'])
        ) {
            throw new AiModuleException(
                'AI service returned an invalid response.',
                'invalid_ai_response',
                502,
            );
        }

        $remappedEvidence = [];
        $seenResponseIndexes = [];

        foreach ($payload['evidence'] as $responseIndex => $item) {
            if (
                !is_array($item)
                || !array_key_exists('index', $item)
                || !is_int($item['index'])
                || !array_key_exists($item['index'], $preparedOriginalIndexes)
                || array_key_exists($item['index'], $seenResponseIndexes)
            ) {
                throw new AiModuleException(
                    'AI service returned an invalid response.',
                    'invalid_ai_response',
                    502,
                );
            }

            $originalIndex = $preparedOriginalIndexes[$item['index']];
            $seenResponseIndexes[$item['index']] = true;
            $item['index'] = $originalIndex;
            $remappedEvidence[] = $item;
        }

        if (count($seenResponseIndexes) !== count($preparedOriginalIndexes)) {
            throw new AiModuleException(
                'AI service returned an invalid response.',
                'invalid_ai_response',
                502,
            );
        }

        $payload['evidence'] = array_merge(
            $remappedEvidence,
            $preparationFailures,
        );

        usort(
            $payload['evidence'],
            fn (array $left, array $right): int =>
                ($left['index'] ?? 0) <=> ($right['index'] ?? 0),
        );

        return $payload;
    }

    private function headers(): array
    {
        $headers = [
            'X-BFP-AI-Client' => 'laravel',
        ];

        if (filled(config('ai.key'))) {
            $headers['X-BFP-AI-Key'] = (string) config('ai.key');
        }

        $bypassCredential = config('ai.vercel_protection_bypass');

        if (
            app()->environment('testing')
            && config('ai.preview_integration_test_enabled') === true
            && config('ai.url') === self::APPROVED_PREVIEW_URL
            && is_string($bypassCredential)
            && trim($bypassCredential) !== ''
        ) {
            $headers['x-vercel-protection-bypass'] = $bypassCredential;
        }

        return $headers;
    }
}
