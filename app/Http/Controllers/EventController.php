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
     * GET / — published events, with a server-side search/category filter.
     */
    public function index(Request $request): View
    {
        $search = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 100) : '';
        $category = in_array($request->query('category'), Event::CATEGORIES, true)
            ? $request->query('category')
            : null;

        $events = Event::query()
            ->published()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('title', 'like', "%{$search}%")
                        ->orWhere('venue', 'like', "%{$search}%");
                });
            })
            ->when($category, fn ($query, $value) => $query->where('category', $value))
            ->orderBy('starts_at')
            ->paginate(9)
            ->withQueryString();

        return view('events.index', [
            'events' => $events,
            'filters' => ['q' => $search, 'category' => $category],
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
