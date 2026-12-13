<?php

namespace App\Http\Requests;

use App\Models\Event;

class UpdateEventRequest extends StoreEventRequest
{
    /**
     * Same rules as creating, except:
     * - a past start time is allowed (e.g. marking an event completed);
     * - capacity may not drop below the seats already taken.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        $rules['starts_at'] = ['required', 'date'];
        $rules['capacity'] = ['required', 'integer', 'min:'.$this->minimumCapacity(), 'max:5000'];

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = parent::messages();

        if ($this->minimumCapacity() > 1) {
            $messages['capacity.min'] = 'Capacity cannot be lower than the :min people already registered.';
        }

        return $messages;
    }

    private function minimumCapacity(): int
    {
        $event = $this->route('event');

        return $event instanceof Event ? max(1, $event->registered_count) : 1;
    }
}
