<?php

namespace Tests\Feature;

use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginLoggingTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_login_is_recorded(): void
    {
        $user = User::factory()->citizen()->create([
            'email' => 'citizen@example.com',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk();

        $this->assertDatabaseHas('login_logs', [
            'user_id' => $user->id,
            'event' => 'login_success',
            'success' => true,
        ]);
    }

    public function test_failed_login_is_recorded_without_storing_password(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'unknown@example.com',
            'password' => 'wrong-password',
        ])->assertUnprocessable();

        $log = LoginLog::query()->latest('id')->firstOrFail();

        $this->assertSame('login_failed', $log->event);
        $this->assertSame('unknown@example.com', $log->email_attempted);
        $this->assertStringNotContainsString('wrong-password', $log->toJson());
    }
}
