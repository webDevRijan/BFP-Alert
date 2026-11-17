<?php

namespace App\Jobs;

use App\Models\NotificationDevice;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\FirebasePushService;
use App\Services\SettingsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendUserPushNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // One attempt avoids automatic duplicate delivery when some devices have
    // already accepted the message. A production system can add an idempotent
    // per-device retry strategy later.
    public int $tries = 1;

    public function __construct(public readonly int $notificationId) {}

    public function handle(FirebasePushService $firebase, SettingsService $settings): void
    {
        if (! config('bfp_alert.integrations.firebase.push_enabled', false)) {
            return;
        }

        $notification = UserNotification::query()->find($this->notificationId);
        if (! $notification) {
            return;
        }

        $user = User::query()->find($notification->user_id);
        if (! $user || ! $user->is_active) {
            return;
        }

        $preferences = $settings->user($user);
        if (! $preferences->push_notifications) {
            return;
        }

        // Exact-match rules are intentional; we have not yet inspected all
        // actual notification types in the report/incident workflows.
        $rules = config('bfp_alert.integrations.firebase.type_preferences', []);
        $type = (string) $notification->type;

        if (! array_key_exists($type, $rules)) {
            Log::notice('FCM skipped: notification type has no approved push preference mapping.', [
                'type' => $type,
                'notification_id' => $notification->id,
            ]);

            return;
        }

        $preferenceKey = $rules[$type];
        if (is_string($preferenceKey) && ! $preferences->getAttribute($preferenceKey)) {
            return;
        }

        $data = is_array($notification->data) ? $notification->data : [];
        $url = is_string($data['url'] ?? null) ? $data['url'] : '/';
        $tag = 'bfp-alert-'.$notification->id;

        NotificationDevice::query()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->where('permission', 'granted')
            ->chunkById(50, function ($devices) use ($firebase, $notification, $url, $tag): void {
                foreach ($devices as $device) {
                    // Refresh status so a device revoked after the job was
                    // queued is skipped when possible.
                    $device->refresh();
                    if ($device->revoked_at !== null || $device->permission !== 'granted') {
                        continue;
                    }

                    try {
                        $registered = $firebase->send(
                            $device->fcm_token,
                            (string) $notification->title,
                            (string) $notification->message,
                            $url,
                            $tag,
                        );

                        if (! $registered) {
                            NotificationDevice::query()
                                ->whereKey($device->id)
                                ->whereNull('revoked_at')
                                ->update(['revoked_at' => now(), 'permission' => 'default']);
                        }

                    } catch (Throwable $exception) {
                        // Record only approved diagnostic categories.
                        // Never log raw exceptions, access tokens, or FCM device tokens.
                        $knownReasons = [
                            'Firebase push delivery is disabled by configuration.' => 'push_disabled',

                            'Firebase project ID is missing or invalid.' => 'invalid_project_id',

                            'Firebase service-account JSON file is missing or unreadable.' => 'credentials_missing_or_unreadable',

                            'Could not obtain a Google OAuth access token for Firebase.' => 'oauth_access_token_missing',
                        ];

                        $message = $exception->getMessage();

                        $reason = $knownReasons[$message]
                            ?? (str_starts_with($message, 'FCM rejected the send request:')
                                ? 'fcm_http_rejected'
                                : 'unexpected_error');

                        Log::warning('FCM device delivery failed.', [
                            'device_id' => $device->id,
                            'notification_id' => $notification->id,
                            'exception_class' => get_class($exception),
                            'failure_reason' => $reason,
                        ]);
                    }
                }
            });
    }
}
