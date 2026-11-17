<?php

namespace App\Services;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class FirebasePushService
{
    private const OAUTH_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    /**
     * Deliver a data-only FCM message. The existing firebase-messaging-sw.js
     * shows background notifications, avoiding automatic duplicate popups
     * caused by combining an FCM notification payload with showNotification().
     *
     * Returns false only when FCM explicitly reports an UNREGISTERED token.
     * Other errors throw so they cannot be mistaken for successful delivery.
     */
    public function send(string $fcmToken, string $title, string $body, string $url = '/', string $tag = 'bfp-alert'): bool
    {
        if (!config('bfp_alert.integrations.firebase.push_enabled', false)) {
            throw new RuntimeException('Firebase push delivery is disabled by configuration.');
        }

        $projectId = (string) config('bfp_alert.integrations.firebase.project_id', '');
        if ($projectId === '' || !preg_match('/^[A-Za-z0-9][A-Za-z0-9-:.]*$/', $projectId)) {
            throw new RuntimeException('Firebase project ID is missing or invalid.');
        }

        $response = Http::acceptJson()
            ->withToken($this->accessToken())
            ->timeout(15)
            ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                'message' => [
                    'token' => $fcmToken,
                    'data' => [
                        'title' => mb_substr(strip_tags($title), 0, 120),
                        'body' => mb_substr(strip_tags($body), 0, 500),
                        'url' => $this->safeRelativeUrl($url),
                        'tag' => mb_substr($tag, 0, 32),
                    ],
                    'webpush' => [
                        'headers' => ['TTL' => '3600'],
                    ],
                ],
            ]);

        if ($response->successful()) {
            return true;
        }

        $status = (string) $response->json('error.status', 'UNKNOWN');
        $details = $response->json('error.details', []);
        $fcmCode = null;
        if (is_array($details)) {
            foreach ($details as $detail) {
                if (is_array($detail)
                    && ($detail['@type'] ?? '') === 'type.googleapis.com/google.firebase.fcm.v1.FcmError') {
                    $fcmCode = $detail['errorCode'] ?? null;
                    break;
                }
            }
        }

        Log::warning('FCM HTTP v1 delivery rejected.', [
            'http_status' => $response->status(),
            'status' => $status,
            'fcm_code' => $fcmCode,
        ]);

        if ($status === 'UNREGISTERED' || $fcmCode === 'UNREGISTERED') {
            return false;
        }

        // INVALID_ARGUMENT is deliberately not interpreted as an invalid token;
        // it can also indicate an incorrect payload. Do not revoke valid devices.
        throw new RuntimeException('FCM rejected the send request: '.$response->status().' '.$status);
    }

    public function credentialsReady(): bool
    {
        return filled(config('bfp_alert.integrations.firebase.project_id'))
            && is_file($this->credentialsPath());
    }

    private function accessToken(): string
    {
        $path = $this->credentialsPath();
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException('Firebase service-account JSON file is missing or unreadable.');
        }

        $cacheKey = 'bfp_fcm_oauth_'.hash('sha256', $path);
        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $credentials = new ServiceAccountCredentials(self::OAUTH_SCOPE, $path);
        $auth = $credentials->fetchAuthToken();
        $token = $auth['access_token'] ?? null;
        if (!is_string($token) || $token === '') {
            throw new RuntimeException('Could not obtain a Google OAuth access token for Firebase.');
        }

        // Google service-account access tokens are normally valid for one hour;
        // expire the cache well before the reported expiry.
        $expiresIn = (int) ($auth['expires_in'] ?? 3600);
        $seconds = max(1, min(3300, $expiresIn - 300));
        Cache::put($cacheKey, $token, now()->addSeconds($seconds));

        return $token;
    }

    private function credentialsPath(): string
    {
        $configured = trim((string) config('bfp_alert.integrations.firebase.credentials_path', ''));
        if ($configured === '') {
            return '';
        }

        if (is_file($configured)) {
            return $configured;
        }

        // Relative paths in backend/.env resolve relative to the Laravel root.
        return base_path($configured);
    }

    private function safeRelativeUrl(string $url): string
    {
        // Only allow same-origin, root-relative navigation paths.
        if (!str_starts_with($url, '/') || str_starts_with($url, '//')
            || preg_match('/[\\\\\x00-\x1F\x7F]/', $url)) {
            return '/';
        }

        return $url;
    }
}
