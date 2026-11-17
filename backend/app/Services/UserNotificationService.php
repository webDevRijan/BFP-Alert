<?php

namespace App\Services;

use App\Events\UserNotificationCreated;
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
    ) {
    }

    public function create(
        User $user,
        string $type,
        string $title,
        string $message,
        array $data = [],
    ): UserNotification {
        $notification = UserNotification::query()->create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $data,
        ]);

        // Preserve the existing in-app and realtime notification behavior.
        $this->realtime->dispatch(new UserNotificationCreated($notification));

        if (config('bfp_alert.integrations.firebase.push_enabled', false)) {
            try {
                SendUserPushNotification::dispatch($notification->id)->afterCommit();
            } catch (Throwable $exception) {
                // Sending push must never prevent emergency workflows from
                // persisting their in-app notification.
                Log::warning('Could not enqueue Firebase push notification.', [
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
            ->each(fn (User $user) => $this->create(
                $user,
                $type,
                $title,
                $message,
                $data,
            ));
    }
}
