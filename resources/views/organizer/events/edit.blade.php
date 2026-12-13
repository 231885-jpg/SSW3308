@extends('layouts.app')

@section('title', 'Edit '.$event->title)

@section('content')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('organizer.events.index') }}">Manage events</a></li>
            <li class="breadcrumb-item"><a href="{{ route('organizer.events.show', $event) }}">{{ $event->title }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">Edit</li>
        </ol>
    </nav>

    <h1 class="h2 mb-3">Edit event</h1>

    <form method="POST" action="{{ route('organizer.events.update', $event) }}" class="card card-body" novalidate>
        @csrf
        @method('PUT')
        @include('organizer.events._form')

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-brand">Save changes</button>
            <a class="btn btn-outline-secondary" href="{{ route('organizer.events.show', $event) }}">Cancel</a>
        </div>
    </form>
@endsection
