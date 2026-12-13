<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegistrationRequest;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    /**
     * POST /registrations
     *
     * Operation 1: insert the registration.
     * Operation 2: increase the event's registered_count.
     * Both run inside one database transaction with the event row locked,
     * so either both are committed or both are rolled back.
     */
    public function store(StoreRegistrationRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $registration = DB::transaction(function () use ($data): Registration {
                // Lock the event row so two people cannot take the last seat at once.
                $event = Event::query()->whereKey($data['event_id'])->lockForUpdate()->firstOrFail();

                if ($event->status !== Event::STATUS_PUBLISHED) {
                    throw ValidationException::withMessages([
                        'event_id' => 'Registration is closed for this event.',
                    ]);
                }

                if ($event->registered_count >= $event->capacity) {
                    throw ValidationException::withMessages([
                        'event_id' => 'Sorry, this event is full.',
                    ]);
                }

                $registration = $event->registrations()->create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'attendance_mode' => $data['attendance_mode'],
                ]);

                $event->registered_count = $event->registered_count + 1;
                $event->save();

                return $registration;
            });
        } catch (UniqueConstraintViolationException) {
            // Two identical submissions raced past validation; the unique index stopped the second.
            throw ValidationException::withMessages([
                'email' => 'This email is already registered for the selected event.',
            ]);
        }

        return redirect()
            ->route('registrations.confirmation')
            ->with('registration_id', $registration->id);
    }

    /**
     * GET /registrations/confirmation — Post/Redirect/Get confirmation page.
     */
    public function confirmation(Request $request): View|RedirectResponse
    {
        $registration = Registration::query()
            ->with('event')
            ->find($request->session()->get('registration_id'));

        if ($registration === null) {
            return redirect()->route('events.index');
        }

        return view('registrations.confirmation', ['registration' => $registration]);
    }
}
