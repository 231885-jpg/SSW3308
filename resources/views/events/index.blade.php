@extends('layouts.app')

@section('title', 'Events')

@section('content')
    <section class="mb-4" aria-labelledby="page-title">
        <h1 id="page-title" class="h2">Campus Events Portal</h1>
        <p class="lead">Discover fictional student events and register your interest in a few seconds.</p>
    </section>

    <section class="mb-5" aria-labelledby="featured-title">
        <h2 id="featured-title" class="h4 mb-3">Featured Events</h2>

        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            @foreach ($events as $event)
                <div class="col">
                    <article class="card h-100 event-card">
                        <div class="card-body d-flex flex-column">
                            <span class="badge text-bg-secondary align-self-start mb-2">{{ $event['category'] }}</span>
                            <h3 class="card-title h5">{{ $event['title'] }}</h3>
                            <p class="card-text small text-body-secondary mb-2">
                                {{ \Illuminate\Support\Carbon::parse($event['starts_at'])->format('D, j M Y · g:i A') }}
                                <br>{{ $event['venue'] }}
                            </p>
                            <p class="card-text">{{ $event['description'] }}</p>
                            <a class="btn btn-outline-success mt-auto align-self-start"
                               href="{{ route('events.show', $event['id']) }}">
                                View details<span class="visually-hidden"> for {{ $event['title'] }}</span>
                            </a>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    </section>

    <section id="register" aria-labelledby="register-title">
        <h2 id="register-title" class="h4 mb-3">Register your interest</h2>
        @include('events._registration-form', ['selectedEventId' => null])
    </section>
@endsection
