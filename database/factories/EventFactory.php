<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $prefixes = ['Campus', 'Faculty', 'Student', 'Open', 'Evening', 'Weekend'];
        $topics = [
            'Coding Night', 'Poster Fair', 'Cloud Workshop', 'Career Talk', 'Robotics Demo',
            'Photography Walk', 'Debate Showcase', 'Startup Pitch Day', 'Futsal Friendly',
            'Music Jam', 'Data Science Meetup', 'Volunteer Briefing',
        ];
        $venues = [
            'Seminar Room A', 'Main Library Foyer', 'Computer Science Lab 2',
            'Student Centre Hall', 'Sports Complex Court 1', 'Online (video call)',
        ];

        return [
            'title' => fake()->randomElement($prefixes).' '.fake()->randomElement($topics),
            'description' => fake()->paragraph(3),
            'category' => fake()->randomElement(Event::CATEGORIES),
            'starts_at' => fake()->dateTimeBetween('+3 days', '+3 months'),
            'venue' => fake()->randomElement($venues),
            'capacity' => fake()->numberBetween(20, 120),
            'status' => Event::STATUS_PUBLISHED,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => Event::STATUS_PUBLISHED]);
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => Event::STATUS_DRAFT]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => Event::STATUS_CANCELLED]);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => Event::STATUS_COMPLETED,
            'starts_at' => fake()->dateTimeBetween('-2 months', '-1 day'),
        ]);
    }
}
