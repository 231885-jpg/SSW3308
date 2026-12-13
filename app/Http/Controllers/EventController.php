<?php

namespace App\Http\Controllers;

use App\Support\EventCatalog;
use Illuminate\View\View;

class EventController extends Controller
{
    /**
     * GET / — list every fictional event.
     */
    public function index(): View
    {
        return view('events.index', [
            'events' => EventCatalog::all(),
            'registrationEvents' => EventCatalog::all(),
        ]);
    }

    /**
     * GET /events/{event} — show one event, or a friendly 404.
     */
    public function show(int $event): View
    {
        $found = EventCatalog::find($event);

        abort_if($found === null, 404, 'Event not found.');

        return view('events.show', [
            'event' => $found,
            'registrationEvents' => EventCatalog::all(),
        ]);
    }
}
