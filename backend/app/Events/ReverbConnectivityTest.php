<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ReverbConnectivityTest implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(public string $testId)
    {
    }

    public function broadcastOn(): array
    {
        return [new Channel('reverb-connectivity-test')];
    }

    public function broadcastAs(): string
    {
        return 'reverb.connectivity-test';
    }

    public function broadcastWith(): array
    {
        return [
            'test_id' => $this->testId,
            'sent_at' => now()->toISOString(),
        ];
    }
}