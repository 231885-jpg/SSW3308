<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Organizer CRUD for events (resource controller).
 * Login and ownership rules are added in Lab 7.
 */
class EventController extends Controller
{
    /**
     * GET /organizer/events — paginated list; filters survive pagination.
     */
    public function index(Request $request): View
    {
        $search = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 100) : '';
        $status = in_array($request->query('status'), Event::STATUSES, true)
            ? $request->query('status')
            : null;

        $events = Event::query()
            ->when($search !== '', fn ($query) => $query->where('title', 'like', "%{$search}%"))
            ->when($status, fn ($query, $value) => $query->where('status', $value))
            ->orderByDesc('starts_at')
            ->paginate(10)
            ->withQueryString();

        return view('organizer.events.index', [
            'events' => $events,
            'filters' => ['q' => $search, 'status' => $status],
            'statuses' => Event::STATUSES,
        ]);
    }

    public function create(): View
    {
        return view('organizer.events.create', [
            'event' => new Event(['status' => Event::STATUS_DRAFT]),
            'statuses' => Event::STATUSES,
            'categories' => Event::CATEGORIES,
        ]);
    }

    public function store(StoreEventRequest $request): RedirectResponse
    {
        $event = Event::create($request->validated());

        return redirect()
            ->route('organizer.events.show', $event)
            ->with('status', "Event “{$event->title}” was created.");
    }

    public function show(Event $event): View
    {
        $event->load(['registrations' => fn ($query) => $query->latest()]);

        return view('organizer.events.show', ['event' => $event]);
    }

    public function edit(Event $event): View
    {
        return view('organizer.events.edit', [
            'event' => $event,
            'statuses' => Event::STATUSES,
            'categories' => Event::CATEGORIES,
        ]);
    }

    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        $event->update($request->validated());

        return redirect()
            ->route('organizer.events.show', $event)
            ->with('status', "Event “{$event->title}” was updated.");
    }

    /**
     * GET /organizer/events/{event}/delete — confirmation step before deleting.
     */
    public function confirmDelete(Event $event): View
    {
        return view('organizer.events.delete', ['event' => $event]);
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        $request->validate(
            ['confirm' => ['accepted']],
            ['confirm.accepted' => 'Tick the box to confirm that you want to delete this event.'],
        );

        if ($event->registrations()->exists()) {
            return redirect()
                ->route('organizer.events.show', $event)
                ->with('error', 'This event already has registrations, so it cannot be deleted. Change its status to cancelled instead.');
        }

        $title = $event->title;
        $event->delete();

        return redirect()
            ->route('organizer.events.index')
            ->with('status', "Event “{$title}” was deleted.");
    }
}
