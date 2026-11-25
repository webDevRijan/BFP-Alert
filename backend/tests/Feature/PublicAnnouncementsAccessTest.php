<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicAnnouncementsAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_read_active_announcements_but_cannot_interact(): void
    {
        $author = User::factory()->create(['role' => Roles::PROVINCIAL_BFP_ADMINISTRATOR, 'is_active' => true]);
        $active = Announcement::query()->create([
            'user_id' => $author->id, 'title' => 'Public safety reminder',
            'content' => 'Official fire safety information.', 'status' => 'active',
            'priority' => 'general', 'likes_count' => 0,
        ]);
        Announcement::query()->create([
            'user_id' => $author->id, 'title' => 'Archived reminder',
            'content' => 'Archived information.', 'status' => 'archived',
            'priority' => 'general', 'likes_count' => 0,
        ]);

        $this->getJson('/api/announcements')->assertOk()
            ->assertJsonCount(1, 'announcements')
            ->assertJsonPath('announcements.0.id', $active->id)
            ->assertJsonPath('announcements.0.liked', false);
        $this->postJson("/api/announcements/{$active->id}/like")->assertUnauthorized();
        $this->deleteJson("/api/announcements/{$active->id}/like")->assertUnauthorized();
        $this->postJson("/api/announcements/{$active->id}/comment", ['text' => 'Guest comment'])->assertUnauthorized();
        $this->assertDatabaseCount('announcement_likes', 0);
        $this->assertDatabaseCount('announcement_comments', 0);
    }
}
