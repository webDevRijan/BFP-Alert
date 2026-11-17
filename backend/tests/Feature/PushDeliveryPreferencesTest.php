<?php

namespace Tests\Feature;

use App\Jobs\SendUserPushNotification;
use App\Models\NotificationDevice;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\FirebasePushService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class PushDeliveryPreferencesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'bfp_alert.integrations.firebase.push_enabled' => true,
            'bfp_alert.integrations.firebase.type_preferences' => [
                'push_test' => null,
                'report.submitted' => 'report_status_notifications',
            ],
        ]);
    }

    private function fixture(string $type = 'report.submitted'): array
    {
        $user = User::factory()->create([
            'role' => 'citizen',
            'is_active' => true,
        ]);

        $preferences = app(SettingsService::class)->user($user);

        $preferences->update([
            'push_notifications' => true,
            'report_status_notifications' => true,
        ]);

        $device = NotificationDevice::create([
            'user_id' => $user->id,
            'fcm_token' => 'test-token-'.$user->id,
            'device_name' => 'Test Browser',
            'browser' => 'Microsoft Edge',
            'platform' => 'Windows',
            'permission' => 'granted',
            'last_used_at' => now(),
            'revoked_at' => null,
        ]);

        $notification = UserNotification::create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => 'Test notification',
            'message' => 'Automated test only',
            'data' => ['url' => '/'],
        ]);

        return [$user, $preferences, $device, $notification];
    }

    private function sendAttempts(int $notificationId): int
    {
        $count = 0;

        $firebase = Mockery::mock(FirebasePushService::class);

        $firebase->shouldReceive('send')
            ->andReturnUsing(function (...$args) use (&$count) {
                $count++;

                return true;
            });

        (new SendUserPushNotification($notificationId))->handle(
            $firebase,
            app(SettingsService::class)
        );

        return $count;
    }

    public function test_enabled_device_receives_push(): void
    {
        [, , , $notification] = $this->fixture();

        $this->assertSame(1, $this->sendAttempts($notification->id));
    }

    public function test_global_push_opt_out_prevents_delivery(): void
    {
        [, $preferences, , $notification] = $this->fixture();

        $preferences->update(['push_notifications' => false]);

        $this->assertSame(0, $this->sendAttempts($notification->id));
    }

    public function test_category_opt_out_prevents_delivery(): void
    {
        [, $preferences, , $notification] = $this->fixture();

        $preferences->update([
            'report_status_notifications' => false,
        ]);

        $this->assertSame(0, $this->sendAttempts($notification->id));
    }

    public function test_revoked_device_does_not_receive_push(): void
    {
        [, , $device, $notification] = $this->fixture();

        $device->update(['revoked_at' => now()]);

        $this->assertSame(0, $this->sendAttempts($notification->id));
    }

    public function test_inactive_user_does_not_receive_push(): void
    {
        [$user, , , $notification] = $this->fixture();

        $user->update(['is_active' => false]);

        $this->assertSame(0, $this->sendAttempts($notification->id));
    }

    public function test_unmapped_notification_is_skipped(): void
    {
        [, , , $notification] = $this->fixture('unmapped.test');

        $this->assertSame(0, $this->sendAttempts($notification->id));
    }
}
