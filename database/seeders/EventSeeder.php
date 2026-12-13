<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Database\Seeder;

/**
 * Seeds 14 fictional events in every status, plus registrations that never
 * exceed an event's capacity. Safe to run with `php artisan migrate:fresh --seed`.
 */
class EventSeeder extends Seeder
{
    public function run(): void
    {
        // The three Lab 1–3 events, kept so earlier screenshots still make sense.
        $coding = Event::factory()->published()->create([
            'title' => 'Campus Coding Night',
            'category' => 'Technology',
            'venue' => 'Computer Science Lab 2',
            'capacity' => 5, // deliberately small: seeded as a FULL event
            'description' => 'An evening of pair programming challenges for beginners and experienced coders.',
        ]);
        Event::factory()->published()->create([
            'title' => 'Green Campus Poster Fair',
            'category' => 'Sustainability',
            'venue' => 'Main Library Foyer',
            'capacity' => 120,
            'description' => 'Student teams present poster ideas for reducing waste and energy use on campus.',
        ]);
        Event::factory()->published()->create([
            'title' => 'Intro to Cloud Workshop',
            'category' => 'Career',
            'venue' => 'Seminar Room A',
            'capacity' => 30,
            'description' => 'A hands-on workshop that explains servers, storage and deployment in plain language.',
        ]);

        Event::factory()->count(5)->published()->create();
        Event::factory()->count(2)->draft()->create();
        Event::factory()->count(2)->cancelled()->create();
        Event::factory()->count(2)->completed()->create();

        // Fill Campus Coding Night exactly to capacity (boundary case for demos).
        Registration::factory()->count($coding->capacity)->for($coding)->create();

        // A few registrations for the other published and completed events,
        // always below capacity. Draft and cancelled events stay empty.
        Event::query()
            ->whereIn('status', [Event::STATUS_PUBLISHED, Event::STATUS_COMPLETED])
            ->whereKeyNot($coding->id)
            ->get()
            ->each(function (Event $event): void {
                $count = random_int(0, min(8, $event->capacity - 1));

                if ($count > 0) {
                    Registration::factory()->count($count)->for($event)->create();
                }
            });
    }
}
