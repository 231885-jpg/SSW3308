@extends('layouts.app')

@section('title', 'Events')

@section('content')
    <section class="mb-4" aria-labelledby="page-title">
        <h1 id="page-title" class="h2">Campus Events Portal</h1>
        <p class="lead">Discover fictional student events and register your interest in a few seconds.</p>
    </section>

    <section class="mb-5" aria-labelledby="featured-title">
        <h2 id="featured-title" class="h4 mb-3">Featured Events</h2>

        {{-- Server-side filter: works without JavaScript. --}}
        <form method="GET" action="{{ route('events.index') }}" class="row g-2 align-items-end mb-3" role="search">
            <div class="col-sm-6 col-lg-5">
                <label for="q" class="form-label">Search title or venue</label>
                <input type="search" id="q" name="q" maxlength="100" class="form-control" value="{{ $filters['q'] }}">
            </div>
            <div class="col-sm-4 col-lg-3">
                <label for="category" class="form-label">Category</label>
                <select id="category" name="category" class="form-select">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected($filters['category'] === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-2 col-lg-2">
                <button type="submit" class="btn btn-outline-success w-100">Filter</button>
            </div>
        </form>

        <p class="text-body-secondary" role="status">
            Showing {{ $events->count() }} of {{ $events->total() }} {{ Str::plural('event', $events->total()) }}.
        </p>

        @if ($events->isEmpty())
            <div class="alert alert-info">No published events match your filters.</div>
        @else
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                @foreach ($events as $event)
                    <div class="col">
                        <article class="card h-100 event-card">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex gap-2 mb-2">
                                    <span class="badge text-bg-secondary">{{ $event->category }}</span>
                                    @if ($event->isFull())
                                        <span class="badge text-bg-danger">Full</span>
                                    @else
                                        <span class="badge text-bg-success">{{ $event->remainingCapacity() }} seats left</span>
                                    @endif
                                </div>
                                <h3 class="card-title h5">{{ $event->title }}</h3>
                                <p class="card-text small text-body-secondary mb-2">
                                    {{ $event->starts_at->format('D, j M Y · g:i A') }}
                                    <br>{{ $event->venue }}
                                </p>
                                <p class="card-text">{{ Str::limit($event->description, 120) }}</p>
                                <a class="btn btn-outline-success mt-auto align-self-start"
                                   href="{{ route('events.show', $event) }}">
                                    View details<span class="visually-hidden"> for {{ $event->title }}</span>
                                </a>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>

            <div class="mt-4">
                {{ $events->links() }}
            </div>
        @endif
    </section>

    <section id="register" aria-labelledby="register-title">
        <h2 id="register-title" class="h4 mb-3">Register your interest</h2>
        @include('events._registration-form', ['selectedEventId' => null])
    </section>
@endsection
