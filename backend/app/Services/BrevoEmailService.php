<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BrevoEmailService
{
    public function configured(): bool
    {
        return (bool) config('bfp_alert.integrations.email.enabled', false)
            && filled(config('bfp_alert.integrations.email.api_key'))
            && filter_var(
                config('bfp_alert.integrations.email.sender_email'),
                FILTER_VALIDATE_EMAIL
            ) !== false;
    }

    public function send(string $to, string $subject, string $message): bool
    {
        if (!$this->configured() || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        $response = Http::acceptJson()
            ->withHeaders([
                'api-key' => (string) config('bfp_alert.integrations.email.api_key'),
            ])
            ->timeout(12)
            ->post('https://api.brevo.com/v3/smtp/email', [
                'sender' => [
                    'email' => (string) config('bfp_alert.integrations.email.sender_email'),
                    'name' => (string) config('bfp_alert.integrations.email.sender_name', 'BFP-Alert'),
                ],
                'to' => [['email' => $to]],
                'subject' => mb_substr(trim(preg_replace('/[\r\n]+/', ' ', strip_tags($subject))), 0, 150),
                'textContent' => mb_substr(strip_tags($message), 0, 3000)
                    . "\n\nBFP-Alert: Please sign in to check your report status."
                    . "\nThis is an automated message; please do not reply.",
            ]);

        if (!$response->successful()) {
            // Do not log recipient addresses, API credentials, or response bodies.
            Log::warning('Brevo email delivery request was rejected.', [
                'http_status' => $response->status(),
            ]);
            return false;
        }

        // An accepted API request is not proof of inbox delivery.
        return true;
    }
}
