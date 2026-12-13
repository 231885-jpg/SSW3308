<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Anyone may register until authentication arrives in Lab 7.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $eventId = (int) $this->input('event_id');

        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => [
                'required', 'string', 'email:rfc', 'max:255',
                // Friendly duplicate check; the unique index is the real guard.
                Rule::unique('registrations', 'email')->where(fn ($query) => $query->where('event_id', $eventId)),
            ],
            'event_id' => [
                'required', 'integer',
                Rule::exists('events', 'id')->where('status', Event::STATUS_PUBLISHED),
            ],
            'attendance_mode' => ['required', 'string', Rule::in(Registration::ATTENDANCE_MODES)],
            'terms' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'event_id' => 'event',
            'attendance_mode' => 'attendance mode',
            'terms' => 'terms and conditions',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'This email is already registered for the selected event.',
            'event_id.exists' => 'Please choose an event that is open for registration.',
            'attendance_mode.in' => 'Choose either in person or online.',
            'terms.accepted' => 'You must accept the terms before registering.',
        ];
    }
}
