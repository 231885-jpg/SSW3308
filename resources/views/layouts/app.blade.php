<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Home') | {{ config('app.name', 'Campus Events Portal') }}</title>
    {{-- Bootstrap 5.3.3 from the official CDN (CSS first, then our small custom.css). --}}
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('css/custom.css') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- Lab 5: our own ES modules, bundled by Vite (type="module" scripts are deferred). --}}
    @vite(['resources/js/app.js'])
    @stack('scripts')
</head>
<body class="d-flex flex-column min-vh-100">
<a class="visually-hidden-focusable btn btn-light m-2 position-absolute" href="#main-content">Skip to main content</a>

<header>
    <nav class="navbar navbar-expand-md navbar-dark bg-brand" aria-label="Main navigation">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="{{ route('events.index') }}">Campus Events Portal</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link @if (request()->routeIs('events.index')) active @endif"
                           @if (request()->routeIs('events.index')) aria-current="page" @endif
                           href="{{ route('events.index') }}">Events</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('events.index') }}#register">Register</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link @if (request()->routeIs('events.explorer')) active @endif"
                           @if (request()->routeIs('events.explorer')) aria-current="page" @endif
                           href="{{ route('events.explorer') }}">Explorer</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link @if (request()->routeIs('organizer.*')) active @endif"
                           @if (request()->routeIs('organizer.*')) aria-current="page" @endif
                           href="{{ route('organizer.events.index') }}">Organizer</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
</header>

<main id="main-content" class="container py-4 flex-grow-1" tabindex="-1">
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    @yield('content')
</main>

<footer class="border-top py-3 mt-auto">
    <div class="container small text-body-secondary">
        Campus Events Portal &middot; SSW3308 laboratory project &middot; all events and people are fictional.
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>
</body>
</html>
