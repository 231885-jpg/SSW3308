@extends('layouts.app')

@section('title', 'Page not found')

@section('content')
    <div class="text-center py-5">
        <p class="display-4 fw-bold text-body-secondary mb-2">404</p>
        <h1 class="h3">We couldn't find that page</h1>
        <p class="text-body-secondary">The event may not exist, or the link may be mistyped.</p>
        <a class="btn btn-brand" href="{{ route('events.index') }}">Browse all events</a>
    </div>
@endsection
