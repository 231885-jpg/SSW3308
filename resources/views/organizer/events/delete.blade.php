@extends('layouts.app')

@section('title', 'Delete '.$event->title)

@section('content')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('organizer.events.index') }}">Manage events</a></li>
            <li class="breadcrumb-item"><a href="{{ route('organizer.events.show', $event) }}">{{ $event->title }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">Delete</li>
        </ol>
    </nav>

    <div class="card border-danger">
        <div class="card-body">
            <h1 class="h3 text-danger">Delete “{{ $event->title }}”?</h1>

            @if ($event->registered_count > 0)
                <p>
                    This event has <strong>{{ $event->registered_count }}</strong>
                    {{ Str::plural('registration', $event->registered_count) }}, so the database will not allow it to be deleted.
                    Edit the event and set its status to <em>cancelled</em> instead.
                </p>
            @else
                <p>This permanently removes the event. It cannot be undone.</p>
            @endif

            <form method="POST" action="{{ route('organizer.events.destroy', $event) }}" novalidate>
                @csrf
                @method('DELETE')

                <div class="form-check mb-3">
                    <input class="form-check-input @error('confirm') is-invalid @enderror" type="checkbox"
                           id="confirm" name="confirm" value="1">
                    <label class="form-check-label" for="confirm">Yes, I want to delete this event.</label>
                    @error('confirm') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-danger">Delete event</button>
                    <a class="btn btn-outline-secondary" href="{{ route('organizer.events.show', $event) }}">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
