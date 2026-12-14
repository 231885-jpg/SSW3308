<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The JSON shape of one event, shared by every JSON endpoint.
 * This is the client–server contract the Vue explorer relies on.
 *
 * @mixin \App\Models\Event
 */
class EventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'venue' => $this->venue,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'capacity' => $this->capacity,
            'registered_count' => $this->registered_count,
            'remaining' => $this->remainingCapacity(),
            'is_full' => $this->isFull(),
            'url' => route('events.show', $this->id),
        ];
    }
}
