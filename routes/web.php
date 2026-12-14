<?php

use App\Http\Controllers\EventAvailabilityController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventJsonController;
use App\Http\Controllers\Organizer\EventController as OrganizerEventController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

/*
| Public pages (Lab 3, now backed by MySQL through Eloquent).
*/
Route::get('/', [EventController::class, 'index'])
    ->name('events.index');

Route::get('/events/{event}', [EventController::class, 'show'])
    ->whereNumber('event')
    ->name('events.show');

// Lab 5: JSON seat availability for the registration form.
Route::get('/events/{event}/availability', EventAvailabilityController::class)
    ->whereNumber('event')
    ->name('events.availability');

// Lab 6: Vue explorer page (Blade supplies config only) and its JSON list.
Route::get('/explorer', [EventController::class, 'explorer'])
    ->name('events.explorer');

Route::get('/json/events', [EventJsonController::class, 'index'])
    ->name('json.events.index');

Route::post('/registrations', [RegistrationController::class, 'store'])
    ->name('registrations.store');

Route::get('/registrations/confirmation', [RegistrationController::class, 'confirmation'])
    ->name('registrations.confirmation');

/*
| Organizer CRUD (Lab 4). Authentication and ownership arrive in Lab 7.
*/
Route::prefix('organizer')->name('organizer.')->group(function () {
    Route::get('events/{event}/delete', [OrganizerEventController::class, 'confirmDelete'])
        ->whereNumber('event')
        ->name('events.delete');

    Route::resource('events', OrganizerEventController::class)
        ->where(['event' => '[0-9]+']);
});
