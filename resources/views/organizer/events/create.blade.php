@extends('layouts.app')

@section('title', 'Create event')

@section('content')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('organizer.events.index') }}">Manage events</a></li>
            <li class="breadcrumb-item active" aria-current="page">Create</li>
        </ol>
    </nav>

    <h1 class="h2 mb-3">Create event</h1>

    <form method="POST" action="{{ route('organizer.events.store') }}" class="card card-body" novalidate>
        @csrf
        @include('organizer.events._form')

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-brand">Save event</button>
            <a class="btn btn-outline-secondary" href="{{ route('organizer.events.index') }}">Cancel</a>
        </div>
    </form>
@endsection
