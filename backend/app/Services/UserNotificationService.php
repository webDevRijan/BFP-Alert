<?php

namespace App\Services;

use App\Events\UserNotificationCreated;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\Roles;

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

        $this->realtime->dispatch(
            new UserNotificationCreated($notification)
        );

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
