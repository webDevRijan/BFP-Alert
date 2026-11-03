<?php

namespace App\Services;

use App\Models\Report;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class ReportLocationGeocoder
{
    private const MIN_LATITUDE = 12.15;
    private const MAX_LATITUDE = 13.65;
    private const MIN_LONGITUDE = 120.65;
    private const MAX_LONGITUDE = 121.70;

    public function resolve(Report $report): Report
    {
        if ($report->latitude !== null && $report->longitude !== null) {
            $report->forceFill([
                'location_source' => $report->location_source ?: 'gps',
                'location_accuracy' => $report->location_accuracy ?: 'exact',
                'geocoding_status' => 'not_needed',
            ])->save();

            return $report->refresh();
        }

        $query = $this->queryFor($report);
        if ($query === '') {
            return $this->mark($report, 'failed', null, null);
        }

        if (!config('services.geocoding.enabled', true)) {
            return $this->mark($report, 'disabled', $query, null);
        }

        try {
            $cacheKey = 'bfp-alert:geocode:'.hash('sha256', mb_strtolower($query));
            $result = Cache::get($cacheKey);

            if (!is_array($result)) {
                $result = RateLimiter::attempt(
                    'bfp-alert:nominatim-geocoding',
                    (int) config('services.geocoding.requests_per_minute', 4),
                    fn () => $this->request($query),
                    60,
                );

                if ($result === false) {
                    return $this->mark($report, 'deferred', $query, null);
                }

                if (is_array($result)) {
                    Cache::put($cacheKey, $result, now()->addDays(30));
                }
            }

            if (!is_array($result) || !$this->insideOrientalMindoro($result)) {
                return $this->mark($report, 'failed', $query, null);
            }

            $report->forceFill([
                'latitude' => $result['latitude'],
                'longitude' => $result['longitude'],
                'location_source' => 'geocoded',
                'location_accuracy' => 'approximate',
                'geocoding_status' => 'resolved',
                'geocoding_provider' => 'nominatim',
                'geocoding_query' => $query,
                'geocoded_at' => now(),
            ])->save();
        } catch (Throwable $exception) {
            report($exception);
            return $this->mark($report, 'failed', $query, 'nominatim');
        }

        return $report->refresh();
    }

    private function request(string $query): ?array
    {
        $response = Http::acceptJson()
            ->withHeaders([
                'User-Agent' => (string) config('services.geocoding.user_agent'),
                'Referer' => (string) config('app.url'),
            ])
            ->timeout((int) config('services.geocoding.timeout', 6))
            ->retry(1, 250)
            ->get((string) config('services.geocoding.base_url'), [
                'q' => $query,
                'format' => 'jsonv2',
                'limit' => 1,
                'countrycodes' => 'ph',
                'addressdetails' => 1,
                'viewbox' => '120.65,13.65,121.70,12.15',
                'bounded' => 1,
                'email' => config('services.geocoding.contact_email'),
            ]);

        $response->throw();
        $first = $response->json('0');
        if (!is_array($first) || !isset($first['lat'], $first['lon'])) return null;

        return [
            'latitude' => (float) $first['lat'],
            'longitude' => (float) $first['lon'],
        ];
    }

    private function queryFor(Report $report): string
    {
        return collect([
            $report->address,
            $report->landmark,
            $report->barangay ? 'Barangay '.$report->barangay : null,
            $report->municipality_city,
            $report->province ?: 'Oriental Mindoro',
            'Philippines',
        ])->filter(fn ($value) => filled($value))->unique()->implode(', ');
    }

    private function insideOrientalMindoro(array $result): bool
    {
        $latitude = (float) ($result['latitude'] ?? 0);
        $longitude = (float) ($result['longitude'] ?? 0);

        return $latitude >= self::MIN_LATITUDE
            && $latitude <= self::MAX_LATITUDE
            && $longitude >= self::MIN_LONGITUDE
            && $longitude <= self::MAX_LONGITUDE;
    }

    private function mark(Report $report, string $status, ?string $query, ?string $provider): Report
    {
        $report->forceFill([
            'location_source' => $report->location_source ?: 'administrative_area',
            'location_accuracy' => $report->location_accuracy ?: 'unconfirmed',
            'geocoding_status' => $status,
            'geocoding_provider' => $provider,
            'geocoding_query' => $query,
        ])->save();

        return $report->refresh();
    }
}
