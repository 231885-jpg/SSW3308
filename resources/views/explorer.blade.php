@extends('layouts.app')

@section('title', 'Event explorer')

@push('scripts')
    @vite(['resources/js/explorer.js'])
@endpush

@section('content')
    <h1 class="h2">Event explorer</h1>
    <p class="lead">Search, filter and register without leaving the page.</p>

    {{-- Blade supplies configuration only; Vue owns everything inside #event-explorer. --}}
    <div id="event-explorer"
         data-api-base="{{ url('/') }}"
         data-csrf-token="{{ csrf_token() }}"
         data-categories="{{ json_encode($categories) }}">
        <noscript>
            <div class="alert alert-warning">
                The explorer needs JavaScript.
                <a href="{{ route('events.index') }}">Use the standard event list instead.</a>
            </div>
        </noscript>
        <p class="text-body-secondary">Loading the explorer…</p>
    </div>
@endsection
