<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\UserNotification;
use App\Services\BrevoEmailService;
use App\Services\SettingsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class SendUserEmailNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // Avoid duplicate delivery if Brevo accepted the request before a failure.
    public int $tries = 1;

    public function __construct(public readonly int $notificationId)
    {
    }

    public function handle(BrevoEmailService $brevo, SettingsService $settings): void
    {
        if (!$brevo->configured()) {
            return;
        }

        $notification = UserNotification::query()->find($this->notificationId);
        if (!$notification) {
            return;
        }

        $user = User::query()->find($notification->user_id);
        if (!$user || !$user->is_active || filter_var($user->email, FILTER_VALIDATE_EMAIL) === false) {
            return;
        }

        $preferences = $settings->user($user);
        if (!$preferences->email_notifications) {
            return;
        }

        // Allowlist for email is intentionally smaller than the push allowlist.
        $rules = config('bfp_alert.integrations.email.type_preferences', []);
        $type = (string) $notification->type;
        if (!array_key_exists($type, $rules)) {
            return;
        }

        $preferenceKey = $rules[$type];
        if (is_string($preferenceKey) && !$preferences->getAttribute($preferenceKey)) {
            return;
        }

        try {
            // Local application-side safety cap: reserve 200 of Brevo Free's
            // 300/day allowance. For consistent limits across restarts,
            // configure a shared/persistent Laravel cache (e.g., database).
            $limitKey = 'bfp-alert:brevo-email:'.now()->toDateString();
            $accepted = RateLimiter::attempt(
                $limitKey,
                200,
                fn () => $brevo->send(
                    (string) $user->email,
                    (string) $notification->title,
                    (string) $notification->message
                ),
                86400
            );

            if ($accepted === false) {
                Log::notice('Email notification not sent (provider rejection or application cap).', [
                    'notification_id' => $notification->id,
                ]);
            }
        } catch (Throwable $exception) {
            // Email must not interrupt incident workflows or Firebase push.
            Log::warning('Email notification delivery failed.', [
                'notification_id' => $notification->id,
                'exception_class' => get_class($exception),
            ]);
        }
    }
}
