<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendChatMessageRequest;
use App\Models\User;
use App\Services\ChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class ChatbotController extends Controller
{
    public function message(
        SendChatMessageRequest $request,
        ChatbotService $chatbotService,
    ): JsonResponse {
        /** @var User|null $user */
        $user = Auth::guard('sanctum')->user();

        $result = $chatbotService->send(
            user: $user,
            conversationUuid: $request->validated('conversation_id'),
            message: $request->validated('message'),
            requestedLanguage: $request->validated('language'),
        );

        return response()->json(
            $result,
            $result['success'] ? 200 : 503
        );
    }
}
