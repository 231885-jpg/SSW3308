<?php

use App\Http\Controllers\EventController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

/*
| Lab 3 routes. All request handling lives in controllers; no business
| logic is placed in route closures.
*/

Route::get('/', [EventController::class, 'index'])
    ->name('events.index');

Route::get('/events/{event}', [EventController::class, 'show'])
    ->whereNumber('event')
    ->name('events.show');

Route::post('/registrations', [RegistrationController::class, 'store'])
    ->name('registrations.store');

Route::get('/registrations/confirmation', [RegistrationController::class, 'confirmation'])
    ->name('registrations.confirmation');
