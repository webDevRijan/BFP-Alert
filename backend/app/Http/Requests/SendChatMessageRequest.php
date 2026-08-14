<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendChatMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:1', 'max:1500'],
            'conversation_id' => ['nullable', 'uuid'],
            'language' => ['nullable', 'in:en,fil'],
        ];
    }
}
