<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lab 6: the JSON contract between Laravel and the Vue explorer.
 */
class EventJsonTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function registration(Event $event, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Aina Test',
            'email' => 'aina@example.test',
            'event_id' => $event->id,
            'attendance_mode' => 'online',
            'terms' => true,
        ], $overrides);
    }

    public function test_explorer_page_mounts_one_vue_root_with_configuration_only(): void
    {
        $this->get(route('events.explorer'))
            ->assertOk()
            ->assertSee('id="event-explorer"', false)
            ->assertSee('data-csrf-token=', false)
            ->assertSee('data-api-base=', false);
    }

    public function test_event_list_json_is_paginated_and_only_published(): void
    {
        Event::factory()->count(8)->published()->create();
        Event::factory()->draft()->create(['title' => 'Secret Draft']);

        $this->getJson(route('json.events.index'))
            ->assertOk()
            ->assertJsonCount(6, 'data')
            ->assertJsonPath('meta.total', 8)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonMissing(['title' => 'Secret Draft'])
            ->assertJsonStructure([
                'data' => [['id', 'title', 'category', 'venue', 'starts_at', 'capacity', 'registered_count', 'remaining', 'is_full', 'url']],
                'meta' => ['current_page', 'last_page', 'total', 'per_page'],
            ]);
    }

    public function test_event_list_json_supports_filters(): void
    {
        Event::factory()->published()->create(['title' => 'Watercolour Session', 'category' => 'Arts', 'capacity' => 10]);
        $full = Event::factory()->published()->create(['title' => 'Robot Arm Demo', 'category' => 'Technology', 'capacity' => 1]);
        Registration::factory()->for($full)->create();

        $this->getJson(route('json.events.index', ['category' => 'Arts']))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Watercolour Session');

        $this->getJson(route('json.events.index', ['availability' => 'full']))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_full', true);

        $this->getJson(route('json.events.index', ['q' => 'robot']))
            ->assertJsonPath('data.0.title', 'Robot Arm Demo');

        // Unknown filter values are ignored rather than causing errors.
        $this->getJson(route('json.events.index', ['category' => 'DROP TABLE', 'availability' => 'maybe']))
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_dates_are_iso_8601(): void
    {
        Event::factory()->published()->create(['starts_at' => '2027-01-14 19:00:00']);

        $this->getJson(route('json.events.index'))
            ->assertJsonPath('data.0.starts_at', fn ($value) => (bool) preg_match('/^2027-01-14T19:00:00[+-]\d{2}:\d{2}$/', $value));
    }

    public function test_json_registration_returns_201_and_updated_seats(): void
    {
        $event = Event::factory()->published()->create(['capacity' => 10]);

        $this->postJson(route('registrations.store'), $this->registration($event))
            ->assertCreated()
            ->assertJsonPath('data.event.id', $event->id)
            ->assertJsonPath('data.event.registered_count', 1)
            ->assertJsonPath('data.event.remaining', 9);

        $this->assertDatabaseHas('registrations', ['event_id' => $event->id, 'email' => 'aina@example.test']);
    }

    public function test_json_registration_validation_returns_422_with_field_keys(): void
    {
        $event = Event::factory()->published()->create();

        $this->postJson(route('registrations.store'), $this->registration($event, [
            'name' => '',
            'email' => 'not-an-email',
            'terms' => false,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'terms']);

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_json_registration_for_full_event_returns_422(): void
    {
        $event = Event::factory()->published()->create(['capacity' => 1]);
        Registration::factory()->for($event)->create();

        $this->postJson(route('registrations.store'), $this->registration($event))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['event_id']);
    }

    public function test_json_duplicate_registration_returns_422(): void
    {
        $event = Event::factory()->published()->create();
        Registration::factory()->for($event)->create(['email' => 'aina@example.test']);

        $this->postJson(route('registrations.store'), $this->registration($event))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_html_form_registration_still_redirects(): void
    {
        $event = Event::factory()->published()->create();

        $this->post(route('registrations.store'), $this->registration($event, ['terms' => '1']))
            ->assertRedirect(route('registrations.confirmation'));
    }
}
