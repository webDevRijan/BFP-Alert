<?php

namespace Tests\Feature;

use Database\Seeders\EmergencyResponseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatbotEmergencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_fire_uses_database_controlled_response(): void
    {
        $this->seed(EmergencyResponseSeeder::class);

        $response = $this->postJson('/api/chatbot/message', [
            'message' => 'May sunog sa bahay namin',
            'language' => 'fil',
        ]);

        $response
            ->assertOk()
            ->assertJson([
                'success' => true,
                'emergency' => true,
                'intent' => 'active_fire',
            ])
            ->assertJsonPath('actions.0.value', '911');
    }

    public function test_prevention_question_is_not_classified_as_active_fire(): void
    {
        $this->seed(EmergencyResponseSeeder::class);

        $response = $this->postJson('/api/chatbot/message', [
            'message' => 'Paano maiwasan ang sunog sa kusina?',
            'language' => 'fil',
        ]);

        $response->assertJsonPath('emergency', false);
    }
}
