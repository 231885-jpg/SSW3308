<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegistrationRequest;
use App\Support\EventCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    /**
     * POST /registrations — only reached when StoreRegistrationRequest passes.
     * Invalid input is redirected back automatically with old input and errors.
     * Persistence is added in Lab 4.
     */
    public function store(StoreRegistrationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $event = EventCatalog::find((int) $data['event_id']);

        return redirect()
            ->route('registrations.confirmation')
            ->with('registration', [
                'name' => $data['name'],
                'email' => $data['email'],
                'attendance_mode' => $data['attendance_mode'],
                'event_title' => $event['title'],
            ]);
    }

    /**
     * GET /registrations/confirmation — Post/Redirect/Get confirmation page.
     */
    public function confirmation(Request $request): View|RedirectResponse
    {
        $registration = $request->session()->get('registration');

        if ($registration === null) {
            return redirect()->route('events.index');
        }

        return view('registrations.confirmation', ['registration' => $registration]);
    }
}
