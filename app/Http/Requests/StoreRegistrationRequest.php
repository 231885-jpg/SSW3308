<?php

namespace App\Http\Requests;

use App\Support\EventCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRegistrationRequest extends FormRequest
{
    public const ATTENDANCE_MODES = ['in_person', 'online'];

    public function authorize(): bool
    {
        // Anyone may register in Lab 3; authentication arrives in Lab 7.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'event_id' => ['required', 'integer', Rule::in(EventCatalog::ids())],
            'attendance_mode' => ['required', 'string', Rule::in(self::ATTENDANCE_MODES)],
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
            'event_id.in' => 'Please choose one of the listed events.',
            'attendance_mode.in' => 'Choose either in person or online.',
            'terms.accepted' => 'You must accept the terms before registering.',
        ];
    }
}
