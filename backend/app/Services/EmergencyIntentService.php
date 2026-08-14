<?php

namespace App\Services;

use App\Models\EmergencyResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class EmergencyIntentService
{
    public function detect(string $message, string $preferredLanguage): ?EmergencyResponse
    {
        $message = $this->normalize($message);

        return $this->responses()
            ->sortByDesc(
                fn (EmergencyResponse $response): int =>
                    ($response->language === $preferredLanguage ? 1000 : 0)
                    + $response->priority
            )
            ->first(function (EmergencyResponse $response) use ($message): bool {
                foreach ($response->trigger_phrases ?? [] as $phrase) {
                    $phrase = $this->normalize((string) $phrase);

                    if ($phrase !== '' && Str::contains($message, $phrase)) {
                        return true;
                    }
                }

                return false;
            });
    }

    public function clearCache(): void
    {
        Cache::forget('chatbot.emergency_responses');
    }

    /** @return Collection<int, EmergencyResponse> */
    private function responses(): Collection
    {
        return Cache::remember(
            'chatbot.emergency_responses',
            now()->addMinutes(10),
            fn () => EmergencyResponse::query()
                ->where('is_active', true)
                ->orderByDesc('priority')
                ->get()
        );
    }

    private function normalize(string $text): string
    {
        $text = Str::lower(Str::ascii($text));
        $text = preg_replace('/[^a-z0-9\s]/u', ' ', $text) ?? $text;
        $text = preg_replace('/\s+/', ' ', $text) ?? $text;

        return trim($text);
    }
}
