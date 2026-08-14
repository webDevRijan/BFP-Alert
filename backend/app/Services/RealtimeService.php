<?php

namespace App\Services;

use Throwable;

class RealtimeService
{
    public function dispatch(object $event): void
    {
        try {
            event($event);
        } catch (Throwable $exception) {
            // Realtime delivery must never invalidate a completed emergency
            // database transaction. The durable database remains the source of truth.
            report($exception);
        }
    }
}
