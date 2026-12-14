<?php

namespace App\Http\Controllers;

use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * GET /json/events — paginated published events for the Vue explorer (Lab 6).
 * Supports the same filters as the Blade list: q, category, availability, page.
 * Lab 7 moves this to a versioned /api/v1 endpoint.
 */
class EventJsonController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = Event::sanitizeFilters($request->query());

        $events = Event::query()
            ->published()
            ->filter($filters)
            ->orderBy('starts_at')
            ->paginate(6)
            ->withQueryString();

        return EventResource::collection($events);
    }
}
