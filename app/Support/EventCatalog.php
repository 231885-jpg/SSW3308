<?php

namespace App\Support;

/**
 * Lab 3 only: a fixed, fictional event list held in PHP.
 * Lab 4 replaces this class with the Event Eloquent model and MySQL.
 */
class EventCatalog
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            1 => [
                'id' => 1,
                'title' => 'Campus Coding Night',
                'category' => 'Technology',
                'starts_at' => '2027-01-14 19:00',
                'venue' => 'Computer Science Lab 2',
                'capacity' => 40,
                'description' => 'An evening of pair programming challenges for beginners and experienced coders.',
            ],
            2 => [
                'id' => 2,
                'title' => 'Green Campus Poster Fair',
                'category' => 'Sustainability',
                'starts_at' => '2027-01-21 10:00',
                'venue' => 'Main Library Foyer',
                'capacity' => 120,
                'description' => 'Student teams present poster ideas for reducing waste and energy use on campus.',
            ],
            3 => [
                'id' => 3,
                'title' => 'Intro to Cloud Workshop',
                'category' => 'Career',
                'starts_at' => '2027-02-04 14:00',
                'venue' => 'Seminar Room A',
                'capacity' => 30,
                'description' => 'A hands-on workshop that explains servers, storage and deployment in plain language.',
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return self::all()[$id] ?? null;
    }

    /**
     * @return list<int>
     */
    public static function ids(): array
    {
        return array_keys(self::all());
    }
}
