{{--
    Shared registration form.
    Expects: $registrationEvents (Collection of published Event models), $selectedEventId (int|null).
    Full events are disabled here for convenience; the server still rejects them.
    Validation is done by StoreRegistrationRequest on the server; the browser
    constraints below are only a convenience.
--}}
@if ($errors->any())
    <div class="alert alert-danger" role="alert" id="error-summary" tabindex="-1">
        <h3 class="h6 mb-2">Please correct {{ $errors->count() }} {{ Str::plural('problem', $errors->count()) }}:</h3>
        <ul class="mb-0">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('registrations.store') }}" class="card card-body" novalidate>
    @csrf

    <div class="row g-3">
        <div class="col-md-6">
            <label for="name" class="form-label">Full name</label>
            <input type="text" id="name" name="name" maxlength="100" autocomplete="name" required
                   value="{{ old('name') }}"
                   class="form-control @error('name') is-invalid @enderror"
                   @error('name') aria-describedby="name-error" @enderror>
            @error('name')
                <div id="name-error" class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" maxlength="255" autocomplete="email" required
                   value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror"
                   @error('email') aria-describedby="email-error" @enderror>
            @error('email')
                <div id="email-error" class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label for="event_id" class="form-label">Event</label>
            <select id="event_id" name="event_id" required
                    class="form-select @error('event_id') is-invalid @enderror"
                    @error('event_id') aria-describedby="event_id-error" @enderror>
                <option value="">Choose an event…</option>
                @foreach ($registrationEvents as $option)
                    <option value="{{ $option->id }}"
                        @selected((string) old('event_id', $selectedEventId) === (string) $option->id)
                        @disabled($option->isFull())>
                        {{ $option->title }}{{ $option->isFull() ? ' (full)' : '' }}
                    </option>
                @endforeach
            </select>
            @error('event_id')
                <div id="event_id-error" class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <fieldset class="col-md-6">
            <legend class="form-label fs-6">Attendance mode</legend>
            @foreach (['in_person' => 'In person', 'online' => 'Online'] as $value => $label)
                <div class="form-check form-check-inline">
                    <input class="form-check-input @error('attendance_mode') is-invalid @enderror" type="radio"
                           name="attendance_mode" id="attendance_{{ $value }}" value="{{ $value }}" required
                           @checked(old('attendance_mode') === $value)>
                    <label class="form-check-label" for="attendance_{{ $value }}">{{ $label }}</label>
                </div>
            @endforeach
            @error('attendance_mode')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </fieldset>

        <div class="col-12">
            <div class="form-check">
                <input class="form-check-input @error('terms') is-invalid @enderror" type="checkbox"
                       id="terms" name="terms" value="1" required @checked(old('terms'))>
                <label class="form-check-label" for="terms">I agree that my details are used only for this event.</label>
                @error('terms')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="col-12">
            <button type="submit" class="btn btn-brand">Submit registration</button>
        </div>
    </div>
</form>
