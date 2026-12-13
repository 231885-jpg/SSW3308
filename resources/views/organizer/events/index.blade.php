@extends('layouts.app')

@section('title', 'Manage events')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h2 mb-0">Manage events</h1>
        <a class="btn btn-brand" href="{{ route('organizer.events.create') }}">Create event</a>
    </div>

    <form method="GET" action="{{ route('organizer.events.index') }}" class="row g-2 align-items-end mb-3" role="search">
        <div class="col-sm-6 col-lg-5">
            <label for="q" class="form-label">Search title</label>
            <input type="search" id="q" name="q" maxlength="100" class="form-control" value="{{ $filters['q'] }}">
        </div>
        <div class="col-sm-4 col-lg-3">
            <label for="status" class="form-label">Status</label>
            <select id="status" name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-2 col-lg-2">
            <button type="submit" class="btn btn-outline-success w-100">Filter</button>
        </div>
    </form>

    @if ($events->isEmpty())
        <div class="alert alert-info">No events match these filters.</div>
    @else
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <caption class="visually-hidden">Events, newest start date first</caption>
                <thead>
                <tr>
                    <th scope="col">Title</th>
                    <th scope="col">Starts</th>
                    <th scope="col">Venue</th>
                    <th scope="col">Seats</th>
                    <th scope="col">Status</th>
                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
                </thead>
                <tbody>
                @foreach ($events as $event)
                    <tr>
                        <td><a href="{{ route('organizer.events.show', $event) }}">{{ $event->title }}</a></td>
                        <td class="text-nowrap">{{ $event->starts_at->format('j M Y, g:i A') }}</td>
                        <td>{{ $event->venue }}</td>
                        <td>{{ $event->registered_count }} / {{ $event->capacity }}</td>
                        <td><span class="badge text-bg-light border">{{ ucfirst($event->status) }}</span></td>
                        <td class="text-nowrap text-end">
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('organizer.events.edit', $event) }}">
                                Edit<span class="visually-hidden"> {{ $event->title }}</span>
                            </a>
                            <a class="btn btn-sm btn-outline-danger" href="{{ route('organizer.events.delete', $event) }}">
                                Delete<span class="visually-hidden"> {{ $event->title }}</span>
                            </a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        {{ $events->links() }}
    @endif
@endsection
