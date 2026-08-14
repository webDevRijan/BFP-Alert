<?php

namespace App\Services;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Support\Str;
use Throwable;

class ChatbotService
{
    public function __construct(
        private readonly EmergencyIntentService $emergencyIntentService,
        private readonly GeminiService $geminiService,
    ) {
    }

    /** @return array<string, mixed> */
    public function send(
        ?User $user,
        ?string $conversationUuid,
        string $message,
        ?string $requestedLanguage = null,
    ): array {
        $language = $requestedLanguage ?: $this->detectLanguage($message);

        $conversation = $this->resolveConversation(
            $user,
            $conversationUuid,
            $language
        );

        $conversation->messages()->create([
            'role' => ChatMessage::ROLE_USER,
            'kind' => ChatMessage::KIND_NORMAL,
            'content' => trim($message),
        ]);

        $emergency = $this->emergencyIntentService->detect($message, $language);

        if ($emergency) {
            $assistantMessage = $conversation->messages()->create([
                'role' => ChatMessage::ROLE_ASSISTANT,
                'kind' => ChatMessage::KIND_EMERGENCY,
                'content' => $emergency->response,
                'metadata' => [
                    'intent' => $emergency->intent,
                    'source' => 'approved_emergency_response',
                ],
            ]);

            $this->touch($conversation);

            return [
                'success' => true,
                'conversation_id' => $conversation->uuid,
                'message_id' => $assistantMessage->id,
                'emergency' => true,
                'intent' => $emergency->intent,
                'reply' => $assistantMessage->content,
                'actions' => $emergency->actions ?? [],
                'language' => $emergency->language,
            ];
        }

        try {
            $history = $conversation->messages()
                ->where('kind', ChatMessage::KIND_NORMAL)
                ->latest('id')
                ->limit(12)
                ->get()
                ->reverse()
                ->values();

            $reply = $this->geminiService->reply($history);

            $assistantMessage = $conversation->messages()->create([
                'role' => ChatMessage::ROLE_ASSISTANT,
                'kind' => ChatMessage::KIND_NORMAL,
                'content' => $reply,
                'metadata' => [
                    'provider' => 'gemini',
                    'model' => config('services.gemini.model'),
                ],
            ]);

            $this->touch($conversation);

            return [
                'success' => true,
                'conversation_id' => $conversation->uuid,
                'message_id' => $assistantMessage->id,
                'emergency' => false,
                'reply' => $assistantMessage->content,
                'actions' => [],
                'language' => $language,
            ];
        } catch (Throwable $exception) {
            report($exception);

            $fallback = $language === 'fil'
                ? 'Pansamantalang hindi available ang fire-safety assistant. Kung may aktuwal na sunog o agarang panganib, lumayo sa ligtas na paraan at tumawag sa 911 o sa lokal na BFP.'
                : 'The fire-safety assistant is temporarily unavailable. For an active fire or immediate danger, move to safety and call 911 or your local BFP station.';

            $assistantMessage = $conversation->messages()->create([
                'role' => ChatMessage::ROLE_ASSISTANT,
                'kind' => ChatMessage::KIND_ERROR,
                'content' => $fallback,
                'metadata' => ['error' => $exception::class],
            ]);

            $this->touch($conversation);

            return [
                'success' => false,
                'conversation_id' => $conversation->uuid,
                'message_id' => $assistantMessage->id,
                'emergency' => false,
                'reply' => $fallback,
                'actions' => [
                    ['type' => 'call', 'label' => 'Call 911', 'value' => '911'],
                ],
                'language' => $language,
            ];
        }
    }

    private function resolveConversation(
        ?User $user,
        ?string $uuid,
        string $language
    ): ChatConversation {
        if ($uuid) {
            $query = ChatConversation::query()->where('uuid', $uuid);

            $user
                ? $query->where(fn ($q) => $q
                    ->whereNull('user_id')
                    ->orWhere('user_id', $user->id))
                : $query->whereNull('user_id');

            if ($conversation = $query->first()) {
                if ($user && $conversation->user_id === null) {
                    $conversation->update(['user_id' => $user->id]);
                }

                return $conversation;
            }
        }

        return ChatConversation::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $user?->id,
            'language' => $language,
            'last_activity_at' => now(),
        ]);
    }

    private function touch(ChatConversation $conversation): void
    {
        $conversation->forceFill(['last_activity_at' => now()])->save();
    }

    private function detectLanguage(string $message): string
    {
        $message = Str::lower(Str::ascii($message));

        $filipinoWords = [
            'ako', 'ang', 'ano', 'bakit', 'bahay', 'dapat', 'gawin',
            'kapag', 'kung', 'may', 'paano', 'para', 'po', 'sunog',
            'tulong', 'usok', 'apoy', 'namin', 'kami',
        ];

        $matches = collect($filipinoWords)
            ->filter(fn (string $word): bool =>
                preg_match('/\b'.preg_quote($word, '/').'\b/u', $message) === 1
            )
            ->count();

        return $matches >= 2 ? 'fil' : 'en';
    }
}
