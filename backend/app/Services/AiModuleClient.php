<?php

namespace App\Services;

use App\Exceptions\AiModuleException;
use App\Models\Report;
use App\Models\ReportMedia;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AiModuleClient
{
    private const HEALTH_CACHE_SECONDS = 30;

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

        if ($media->isEmpty()) {
            throw new AiModuleException(
                'No compatible image evidence was supplied.',
                'no_visual_evidence',
                422,
            );
        }

        $pending = Http::connectTimeout(config('ai.connect_timeout'))
            ->timeout(config('ai.timeout'))
            ->withHeaders($this->headers())
            ->acceptJson();

        $streams = [];

        try {
            foreach ($media->values() as $index => $item) {
                /** @var ReportMedia $item */
                $disk = app(ReportMediaStorage::class)->diskFor($item->path);

                if ($disk === null) {
                    throw new AiModuleException(
                        "Evidence file #{$item->id} is missing from private storage.",
                        'evidence_missing',
                        422,
                    );
                }

                $stream = Storage::disk($disk)->readStream($item->path);

                if (!is_resource($stream)) {
                    throw new AiModuleException(
                        "Evidence file #{$item->id} could not be opened.",
                        'evidence_unreadable',
                        422,
                    );
                }

                $streams[] = $stream;

                $pending = $pending->attach(
                    'images',
                    $stream,
                    $item->original_name ?: "report-image-{$item->id}.jpg",
                    ['Content-Type' => $item->mime_type ?: 'application/octet-stream'],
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

        if (!is_array($payload) || !isset($payload['overall'], $payload['evidence'])) {
            throw new AiModuleException(
                'AI service returned an invalid response.',
                'invalid_ai_response',
                502,
            );
        }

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

        return $headers;
    }
}
