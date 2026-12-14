<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public, read-only event pages. Only published events are visible here.
 */
class EventController extends Controller
{
    /**
     * GET / — published events, with a server-side filter that works without JavaScript.
     */
    public function index(Request $request): View
    {
        $filters = Event::sanitizeFilters($request->query());

        $events = Event::query()
            ->published()
            ->filter($filters)
            ->orderBy('starts_at')
            ->paginate(9)
            ->withQueryString();

        return view('events.index', [
            'events' => $events,
            'filters' => $filters,
            'categories' => Event::CATEGORIES,
            'registrationEvents' => $this->registrationEvents(),
        ]);
    }

    /**
     * GET /events/{event} — 404 for unknown IDs and for unpublished events.
     */
    public function show(Event $event): View
    {
        abort_unless($event->status === Event::STATUS_PUBLISHED, 404);

        return view('events.show', [
            'event' => $event,
            'registrationEvents' => $this->registrationEvents(),
        ]);
    }

    /**
     * GET /explorer — Blade only hands configuration to Vue (Lab 6).
     */
    public function explorer(): View
    {
        return view('explorer', ['categories' => Event::CATEGORIES]);
    }

    /**
     * @return Collection<int, Event>
     */
    private function registrationEvents(): Collection
    {
        return Event::query()
            ->published()
            ->orderBy('starts_at')
            ->get(['id', 'title', 'capacity', 'registered_count']);
    }
}
