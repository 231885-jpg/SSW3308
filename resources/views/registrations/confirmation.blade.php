@extends('layouts.app')

@section('title', 'Registration received')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-success">
                <div class="card-body">
                    <h1 class="h3 text-success">Registration received</h1>
                    <p>Thank you, <strong>{{ $registration->name }}</strong>. Your seat has been saved.</p>

                    <dl class="row mb-0">
                        <dt class="col-sm-4">Reference</dt>
                        <dd class="col-sm-8">#{{ $registration->id }}</dd>
                        <dt class="col-sm-4">Event</dt>
                        <dd class="col-sm-8">{{ $registration->event->title }}</dd>
                        <dt class="col-sm-4">Date and time</dt>
                        <dd class="col-sm-8">{{ $registration->event->starts_at->format('l, j F Y · g:i A') }}</dd>
                        <dt class="col-sm-4">Email</dt>
                        <dd class="col-sm-8">{{ $registration->email }}</dd>
                        <dt class="col-sm-4">Attendance</dt>
                        <dd class="col-sm-8">{{ $registration->attendance_mode === 'online' ? 'Online' : 'In person' }}</dd>
                    </dl>
                </div>
            </div>

            <a class="btn btn-outline-success mt-3" href="{{ route('events.index') }}">Back to events</a>
        </div>
    </div>
@endsection
