<?php

namespace App\Services;

use App\Models\ChatMessage;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiService
{
    /**
     * @param Collection<int, ChatMessage> $messages
     *
     * @throws RequestException
     * @throws RuntimeException
     */
    public function reply(Collection $messages): string
    {
        $apiKey = (string) config('services.gemini.key');
        $model = (string) config('services.gemini.model');
        $baseUrl = rtrim((string) config('services.gemini.base_url'), '/');

        if ($apiKey === '') {
            throw new RuntimeException('GEMINI_API_KEY is not configured.');
        }

        $contents = $this->buildContents($messages);

        $response = Http::acceptJson()
            ->withHeaders([
                'x-goog-api-key' => $apiKey,
                'Content-Type' => 'application/json',
            ])
            ->connectTimeout(10)
            ->timeout(35)
            ->retry(2, 500, throw: false)
            ->post(
                "{$baseUrl}/models/{$model}:generateContent",
                [
                    'systemInstruction' => [
                        'parts' => [
                            ['text' => $this->systemInstruction()],
                        ],
                    ],
                    'contents' => $contents,
                    'generationConfig' => [
                        'temperature' => 0.2,
                        'maxOutputTokens' => 450,
                    ],
                ]
            );

        if ($response->failed()) {
            logger()->error('Gemini chatbot request failed.', [
                'status' => $response->status(),
                'response' => $response->json() ?? $response->body(),
            ]);

            $response->throw();
        }

        $parts = data_get($response->json(), 'candidates.0.content.parts', []);

        $reply = collect(is_array($parts) ? $parts : [])
            ->pluck('text')
            ->filter(fn ($text) => is_string($text) && trim($text) !== '')
            ->implode("\n");

        if (trim($reply) === '') {
            throw new RuntimeException('Gemini returned an empty response.');
        }

        return trim($reply);
    }

    /**
     * @param Collection<int, ChatMessage> $messages
     * @return array<int, array{role:string,parts:array<int,array{text:string}>}>
     */
    private function buildContents(Collection $messages): array
    {
        $contents = [];

        foreach ($messages as $message) {
            if ($message->kind !== ChatMessage::KIND_NORMAL) {
                continue;
            }

            $role = $message->role === ChatMessage::ROLE_ASSISTANT
                ? 'model'
                : 'user';

            $text = trim($message->content);

            if ($text === '') {
                continue;
            }

            $contents[] = [
                'role' => $role,
                'parts' => [
                    ['text' => $text],
                ],
            ];
        }

        while ($contents !== [] && $contents[0]['role'] !== 'user') {
            array_shift($contents);
        }

        return array_values($contents);
    }

    private function systemInstruction(): string
    {
        return <<<'PROMPT'
You are the BFP-Alert Fire Safety Assistant for a Philippine fire-reporting system.

PURPOSE
- Answer questions about fire prevention, preparedness, safe evacuation, emergency reporting, and BFP-Alert.
- Use simple and calm language.
- Reply in Filipino when the user writes mainly in Filipino; otherwise use English.
- Keep most responses under 130 words.

STRICT SAFETY RULES
- Never claim to be a firefighter, dispatcher, doctor, or government official.
- Never claim that BFP received or verified a report, dispatched personnel, or contacted a station.
- Never invent report status, live incidents, station locations, hotline numbers, routes, or assigned personnel.
- Never tell anyone to enter or return to a burning building.
- Never provide instructions for starting fires, bypassing safety equipment, creating explosives, or harming people.
- During a possible active emergency, prioritize moving to safety and calling 911 or the local BFP.
- Clearly state uncertainty when official BFP judgment is required.

CURRENT BFP-ALERT STATUS
- Authentication, user profiles, announcements, comments, and likes are implemented.
- Incident, report, and station backend modules are still under development.
- Do not pretend to access unfinished live data.
- If asked for report status or the nearest station, explain that live lookup is being integrated. For an emergency, tell the user to call 911.

PLANNED BFP-ALERT FEATURES
- Guest and registered reporting
- GPS and map-pin location
- Photo/video evidence
- 911 shortcut
- BFP report verification
- GIS monitoring and route support
- Incident response timeline
- Real-time notifications
- AI-assisted decision support
- Fire-safety guidance and announcements

Politely decline unrelated questions.
PROMPT;
    }
}
