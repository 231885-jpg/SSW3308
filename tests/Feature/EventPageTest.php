<?php

namespace Tests\Feature;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lab 3 behaviour, now backed by the database. Every test creates its own data.
 */
class EventPageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function validRegistration(Event $event, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Aina Test',
            'email' => 'aina@example.test',
            'event_id' => $event->id,
            'attendance_mode' => 'in_person',
            'terms' => '1',
        ], $overrides);
    }

    public function test_event_list_returns_200_and_shows_only_published_events(): void
    {
        Event::factory()->published()->create(['title' => 'Visible Published Event']);
        Event::factory()->draft()->create(['title' => 'Hidden Draft Event']);

        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('Visible Published Event')
            ->assertDontSee('Hidden Draft Event');
    }

    public function test_event_list_can_be_filtered_by_category_on_the_server(): void
    {
        Event::factory()->published()->create(['title' => 'Robot Arm Demo', 'category' => 'Technology']);
        Event::factory()->published()->create(['title' => 'Watercolour Session', 'category' => 'Arts']);

        // Check the card list itself: the registration dropdown still lists every published event.
        $this->get(route('events.index', ['category' => 'Arts']))
            ->assertOk()
            ->assertViewHas('events', fn ($events) => $events->pluck('title')->all() === ['Watercolour Session']);
    }

    public function test_known_event_detail_returns_200(): void
    {
        $event = Event::factory()->published()->create(['title' => 'Campus Coding Night']);

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('Campus Coding Night');
    }

    public function test_unknown_event_detail_returns_friendly_404(): void
    {
        $this->get('/events/999')
            ->assertNotFound()
            ->assertSee("We couldn't find that page", false);
    }

    public function test_unpublished_event_detail_returns_404(): void
    {
        $draft = Event::factory()->draft()->create();

        $this->get(route('events.show', $draft))->assertNotFound();
    }

    public function test_non_numeric_event_id_returns_404(): void
    {
        $this->get('/events/abc')->assertNotFound();
    }

    public function test_invalid_registration_redirects_back_with_errors(): void
    {
        $this->from(route('events.index'))
            ->post(route('registrations.store'), [
                'name' => '',
                'email' => 'not-an-email',
                'event_id' => 999,
                'attendance_mode' => 'teleport',
            ])
            ->assertStatus(302)
            ->assertRedirect(route('events.index'))
            ->assertSessionHasErrors(['name', 'email', 'event_id', 'attendance_mode', 'terms'])
            ->assertSessionHasInput('email', 'not-an-email');

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_valid_registration_is_saved_and_confirmed(): void
    {
        $event = Event::factory()->published()->create(['title' => 'Intro to Cloud Workshop']);

        $this->followingRedirects()
            ->post(route('registrations.store'), $this->validRegistration($event))
            ->assertOk()
            ->assertSee('Registration received')
            ->assertSee('Intro to Cloud Workshop');

        $this->assertDatabaseHas('registrations', [
            'event_id' => $event->id,
            'email' => 'aina@example.test',
        ]);
    }

    public function test_confirmation_without_a_registration_redirects_home(): void
    {
        $this->get(route('registrations.confirmation'))
            ->assertRedirect(route('events.index'));
    }

    public function test_user_input_is_escaped_in_blade_output(): void
    {
        $event = Event::factory()->published()->create();

        $this->followingRedirects()
            ->post(route('registrations.store'), $this->validRegistration($event, [
                'name' => '<script>alert(1)</script>',
            ]))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }
}
