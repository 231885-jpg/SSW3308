<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\JsonResponse;

/**
 * GET /events/{event}/availability — remaining seats as JSON (Lab 5, Task 4).
 * Unknown or unpublished events return a JSON 404.
 */
class EventAvailabilityController extends Controller
{
    public function __invoke(Event $event): JsonResponse
    {
        abort_unless($event->status === Event::STATUS_PUBLISHED, 404, 'Event not found.');

        return response()->json([
            'data' => [
                'id' => $event->id,
                'title' => $event->title,
                'capacity' => $event->capacity,
                'registered_count' => $event->registered_count,
                'remaining' => $event->remainingCapacity(),
                'is_full' => $event->isFull(),
            ],
        ]);
    }
}
