<?php

namespace Tests\Feature;

use App\Services\BrevoEmailService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BrevoEmailServiceTest extends TestCase
{
    public function test_disabled_email_never_contacts_brevo(): void
    {
        config()->set('bfp_alert.integrations.email.enabled', false);
        Http::fake();

        $this->assertFalse(app(BrevoEmailService::class)->send(
            'recipient@example.com', 'Test subject', 'Test body'
        ));
        Http::assertNothingSent();
    }

    public function test_configured_service_sends_only_the_expected_api_request(): void
    {
        config()->set('bfp_alert.integrations.email', [
            'enabled' => true,
            'api_key' => 'fake-test-key',
            'sender_email' => 'sender@example.com',
            'sender_name' => 'BFP-Alert',
        ]);

        Http::fake([
            'api.brevo.com/v3/smtp/email' => Http::response(['messageId' => 'test-id'], 201),
        ]);

        $this->assertTrue(app(BrevoEmailService::class)->send(
            'recipient@example.com', 'Report verified', 'Your report was verified.'
        ));

        Http::assertSent(fn ($request) => $request->url() === 'https://api.brevo.com/v3/smtp/email'
            && $request->hasHeader('api-key', 'fake-test-key')
            && $request['to'][0]['email'] === 'recipient@example.com');
    }

    public function test_invalid_recipient_is_not_sent(): void
    {
        config()->set('bfp_alert.integrations.email', [
            'enabled' => true,
            'api_key' => 'fake-test-key',
            'sender_email' => 'sender@example.com',
        ]);
        Http::fake();

        $this->assertFalse(app(BrevoEmailService::class)->send('invalid-address', 'Test', 'Test'));
        Http::assertNothingSent();
    }
}
