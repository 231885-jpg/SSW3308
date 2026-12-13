<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Organizer authentication and ownership are added in Lab 7.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'category' => ['required', 'string', Rule::in(Event::CATEGORIES)],
            'starts_at' => ['required', 'date', 'after:now'],
            'venue' => ['required', 'string', 'min:3', 'max:150'],
            'capacity' => ['required', 'integer', 'min:1', 'max:5000'],
            'status' => ['required', 'string', Rule::in(Event::STATUSES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'starts_at' => 'start date and time',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'starts_at.after' => 'A new event must start in the future.',
        ];
    }
}
