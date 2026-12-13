@extends('layouts.app')

@section('title', $event->title)

@section('content')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('organizer.events.index') }}">Manage events</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $event->title }}</li>
        </ol>
    </nav>

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <span class="badge text-bg-light border mb-2">{{ ucfirst($event->status) }}</span>
            <h1 class="h2 mb-0">{{ $event->title }}</h1>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="{{ route('organizer.events.edit', $event) }}">Edit</a>
            <a class="btn btn-outline-danger" href="{{ route('organizer.events.delete', $event) }}">Delete</a>
        </div>
    </div>

    <dl class="row">
        <dt class="col-sm-3">Category</dt>
        <dd class="col-sm-9">{{ $event->category }}</dd>
        <dt class="col-sm-3">Starts</dt>
        <dd class="col-sm-9">{{ $event->starts_at->format('l, j F Y · g:i A') }}</dd>
        <dt class="col-sm-3">Venue</dt>
        <dd class="col-sm-9">{{ $event->venue }}</dd>
        <dt class="col-sm-3">Seats</dt>
        <dd class="col-sm-9">{{ $event->registered_count }} of {{ $event->capacity }} taken ({{ $event->remainingCapacity() }} left)</dd>
    </dl>
    <p class="text-break">{{ $event->description }}</p>

    <h2 class="h4 mt-4">Registrations ({{ $event->registrations->count() }})</h2>
    @if ($event->registrations->isEmpty())
        <p class="text-body-secondary">No one has registered yet.</p>
    @else
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Name</th>
                    <th scope="col">Email</th>
                    <th scope="col">Attendance</th>
                    <th scope="col">Registered</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($event->registrations as $registration)
                    <tr>
                        <td>{{ $registration->id }}</td>
                        <td>{{ $registration->name }}</td>
                        <td>{{ $registration->email }}</td>
                        <td>{{ $registration->attendance_mode === 'online' ? 'Online' : 'In person' }}</td>
                        <td class="text-nowrap">{{ $registration->created_at->format('j M Y, g:i A') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
