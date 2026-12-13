@extends('layouts.app')

@section('title', $event->title)

@section('content')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('events.index') }}">Events</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $event->title }}</li>
        </ol>
    </nav>

    <article class="mb-5">
        <span class="badge text-bg-secondary mb-2">{{ $event->category }}</span>
        <h1 class="h2">{{ $event->title }}</h1>

        <dl class="row mt-3">
            <dt class="col-sm-3">Date and time</dt>
            <dd class="col-sm-9">{{ $event->starts_at->format('l, j F Y · g:i A') }}</dd>
            <dt class="col-sm-3">Venue</dt>
            <dd class="col-sm-9">{{ $event->venue }}</dd>
            <dt class="col-sm-3">Seats</dt>
            <dd class="col-sm-9">
                {{ $event->registered_count }} of {{ $event->capacity }} taken
                @if ($event->isFull())
                    <span class="badge text-bg-danger ms-1">Full</span>
                @endif
            </dd>
        </dl>

        <p class="text-break">{{ $event->description }}</p>
    </article>

    <section id="register" aria-labelledby="register-title">
        <h2 id="register-title" class="h4 mb-3">Register for this event</h2>
        @include('events._registration-form', ['selectedEventId' => $event->id])
    </section>
@endsection
