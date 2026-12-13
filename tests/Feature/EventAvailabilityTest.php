<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lab 5: JSON endpoint used by resources/js/modules/availability.js,
 * plus the server-side fallback that keeps working without JavaScript.
 */
class EventAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_availability_returns_remaining_seats_as_json(): void
    {
        $event = Event::factory()->published()->create(['capacity' => 5]);
        Registration::factory()->count(2)->for($event)->create();

        $this->getJson(route('events.availability', $event))
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'id' => $event->id,
                    'title' => $event->title,
                    'capacity' => 5,
                    'registered_count' => 2,
                    'remaining' => 3,
                    'is_full' => false,
                ],
            ]);
    }

    public function test_full_event_reports_zero_remaining(): void
    {
        $event = Event::factory()->published()->create(['capacity' => 1]);
        Registration::factory()->for($event)->create();

        $this->getJson(route('events.availability', $event))
            ->assertOk()
            ->assertJsonPath('data.remaining', 0)
            ->assertJsonPath('data.is_full', true);
    }

    public function test_unknown_event_returns_json_404(): void
    {
        $this->getJson('/events/999/availability')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    public function test_unpublished_event_returns_json_404(): void
    {
        $draft = Event::factory()->draft()->create();

        $this->getJson(route('events.availability', $draft))->assertNotFound();
    }

    public function test_server_side_availability_filter_works_without_javascript(): void
    {
        $open = Event::factory()->published()->create(['title' => 'Open Seats Event', 'capacity' => 10]);
        $full = Event::factory()->published()->create(['title' => 'Packed Out Event', 'capacity' => 1]);
        Registration::factory()->for($full)->create();

        // Compare the card list only: the registration dropdown lists every published event.
        $this->get(route('events.index', ['availability' => 'full']))
            ->assertOk()
            ->assertViewHas('events', fn ($events) => $events->pluck('title')->all() === ['Packed Out Event']);

        $this->get(route('events.index', ['availability' => 'available']))
            ->assertOk()
            ->assertViewHas('events', fn ($events) => $events->pluck('title')->all() === ['Open Seats Event']);
    }

    public function test_event_cards_carry_data_attributes_for_progressive_filtering(): void
    {
        Event::factory()->published()->create(['title' => 'Data Attribute Event', 'category' => 'Arts']);

        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('data-event-filter', false)
            ->assertSee('data-category="Arts"', false)
            ->assertSee('data-available="1"', false)
            ->assertDontSee('onclick=', false);
    }
}
