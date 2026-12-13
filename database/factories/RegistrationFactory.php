<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Registration>
 */
class RegistrationFactory extends Factory
{
    protected $model = Registration::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'attendance_mode' => fake()->randomElement(Registration::ATTENDANCE_MODES),
        ];
    }

    /**
     * Keep the event's seat counter in step with factory-made registrations.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Registration $registration): void {
            Event::query()->whereKey($registration->event_id)->increment('registered_count');
        });
    }
}
