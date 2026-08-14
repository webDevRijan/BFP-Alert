<?php

namespace App\Services;

use App\Exceptions\AiModuleException;
use App\Models\Report;
use App\Models\ReportMedia;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AiModuleClient
{
    public function health(): array
    {
        if (!config('ai.enabled')) {
            return [
                'available' => false,
                'ready' => false,
                'message' => 'AI service is disabled in Laravel configuration.',
            ];
        }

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
                ];
            }

            return array_merge(
                ['available' => true],
                $response->json() ?: [],
            );
        } catch (Throwable $error) {
            return [
                'available' => false,
                'ready' => false,
                'message' => 'AI service is unreachable: '.$error->getMessage(),
            ];
        }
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
                if (!Storage::disk('local')->exists($item->path)) {
                    throw new AiModuleException(
                        "Evidence file #{$item->id} is missing from private storage.",
                        'evidence_missing',
                        422,
                    );
                }

                $stream = fopen(Storage::disk('local')->path($item->path), 'rb');
                if ($stream === false) {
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
