<?php

namespace App\Services;

use App\Events\UserNotificationCreated;
use App\Jobs\SendUserEmailNotification;
use App\Jobs\SendUserPushNotification;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\Roles;
use Illuminate\Support\Facades\Log;
use Throwable;

class UserNotificationService
{
    public function __construct(
        private readonly RealtimeService $realtime,
    ) {}

    public function create(
        User $user,
        string $type,
        string $title,
        string $message,
        array $data = [],
    ): UserNotification {
        // Store the notification in the database.
        $notification = UserNotification::query()->create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $data,
        ]);

        // Preserve the existing in-app and realtime notification behavior.
        $this->realtime->dispatch(
            new UserNotificationCreated($notification)
        );

        // Send Firebase push notifications when enabled.
        if (config('bfp_alert.integrations.firebase.push_enabled', false)) {
            try {
                // Use Laravel's deferred queue connection.
                //
                // This processes the push job after the HTTP response
                // without requiring a dedicated queue worker.
                //
                // The afterCommit() call ensures that database
                // transactions are committed before sending push.
                SendUserPushNotification::dispatch($notification->id)
                    ->onConnection('deferred')
                    ->afterCommit();

            } catch (Throwable $exception) {
                // Firebase push must never prevent emergency workflows
                // from persisting their in-app notifications.
                Log::warning(
                    'Could not dispatch Firebase push notification.',
                    [
                        'notification_id' => $notification->id,
                        'exception_class' => get_class($exception),
                    ]
                );
            }
        }

        // Email is independent of Firebase push and uses a deliberately
        // limited set of approved notification types.
        if (config('bfp_alert.integrations.email.enabled', false)
            && array_key_exists($type, config('bfp_alert.integrations.email.type_preferences', []))) {
            try {
                SendUserEmailNotification::dispatch($notification->id)
                    ->onConnection('deferred')
                    ->afterCommit();
            } catch (Throwable $exception) {
                Log::warning('Could not dispatch email notification.', [
                    'notification_id' => $notification->id,
                    'exception_class' => get_class($exception),
                ]);
            }
        }

        return $notification;
    }

    public function notifyOperationalUsers(
        string $type,
        string $title,
        string $message,
        array $data = [],
    ): void {
        User::query()
            ->whereIn('role', Roles::operational())
            ->where('is_active', true)
            ->get()
            ->each(
                fn (User $user) => $this->create(
                    $user,
                    $type,
                    $title,
                    $message,
                    $data,
                )
            );
    }
}
