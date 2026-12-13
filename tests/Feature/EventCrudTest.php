<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/**
 * Lab 4: organizer CRUD, validation, duplicate/capacity rules,
 * transaction rollback and database constraints.
 */
class EventCrudTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function validEventData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Robotics Club Open Day',
            'description' => 'Try fictional robot kits and meet the club committee.',
            'category' => 'Technology',
            'starts_at' => now()->addWeeks(2)->format('Y-m-d\TH:i'),
            'venue' => 'Student Centre Hall',
            'capacity' => 50,
            'status' => Event::STATUS_PUBLISHED,
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function registrationFor(Event $event, string $email = 'student@example.test'): array
    {
        return [
            'name' => 'Test Student',
            'email' => $email,
            'event_id' => $event->id,
            'attendance_mode' => 'online',
            'terms' => '1',
        ];
    }

    // ---------------------------------------------------------------- Read

    public function test_index_is_paginated_and_keeps_filters_in_page_links(): void
    {
        Event::factory()->count(12)->published()->create();
        Event::factory()->draft()->create(['title' => 'Only Draft Event']);

        $this->get(route('organizer.events.index', ['status' => 'published']))
            ->assertOk()
            ->assertViewHas('events', fn ($events) => $events->count() === 10 && $events->total() === 12)
            ->assertSee('status=published', false)
            ->assertDontSee('Only Draft Event');

        $this->get(route('organizer.events.index', ['status' => 'draft']))
            ->assertOk()
            ->assertSee('Only Draft Event');
    }

    public function test_show_page_lists_registrations(): void
    {
        $registration = Registration::factory()->create(['name' => 'Farid Example']);

        $this->get(route('organizer.events.show', $registration->event_id))
            ->assertOk()
            ->assertSee('Farid Example');
    }

    // -------------------------------------------------------------- Create

    public function test_valid_event_is_created_with_success_message(): void
    {
        $this->followingRedirects()
            ->post(route('organizer.events.store'), $this->validEventData())
            ->assertOk()
            ->assertSee('was created');

        $this->assertDatabaseHas('events', [
            'title' => 'Robotics Club Open Day',
            'capacity' => 50,
            'registered_count' => 0,
        ]);
    }

    public function test_invalid_event_is_rejected_and_form_is_repopulated(): void
    {
        $this->from(route('organizer.events.create'))
            ->post(route('organizer.events.store'), $this->validEventData([
                'title' => '',
                'capacity' => 0,
                'starts_at' => now()->subDay()->format('Y-m-d\TH:i'),
                'status' => 'deleted',
            ]))
            ->assertRedirect(route('organizer.events.create'))
            ->assertSessionHasErrors(['title', 'capacity', 'starts_at', 'status'])
            ->assertSessionHasInput('venue', 'Student Centre Hall');

        $this->assertDatabaseCount('events', 0);
    }

    public function test_registered_count_cannot_be_mass_assigned(): void
    {
        $this->post(route('organizer.events.store'), $this->validEventData(['registered_count' => 40]));

        $this->assertDatabaseHas('events', ['title' => 'Robotics Club Open Day', 'registered_count' => 0]);
    }

    // -------------------------------------------------------------- Update

    public function test_event_can_be_updated(): void
    {
        $event = Event::factory()->create();

        $this->put(route('organizer.events.update', $event), $this->validEventData(['title' => 'Renamed Event']))
            ->assertRedirect(route('organizer.events.show', $event))
            ->assertSessionHas('status');

        $this->assertSame('Renamed Event', $event->fresh()->title);
    }

    public function test_capacity_cannot_drop_below_seats_already_taken(): void
    {
        $event = Event::factory()->create(['capacity' => 10]);
        Registration::factory()->count(3)->for($event)->create();

        $this->from(route('organizer.events.edit', $event))
            ->put(route('organizer.events.update', $event), $this->validEventData(['capacity' => 2]))
            ->assertRedirect(route('organizer.events.edit', $event))
            ->assertSessionHasErrors('capacity');

        $this->assertSame(10, $event->fresh()->capacity);

        // Boundary: exactly the number already registered is allowed.
        $this->put(route('organizer.events.update', $event), $this->validEventData(['capacity' => 3]))
            ->assertSessionHasNoErrors();
        $this->assertSame(3, $event->fresh()->capacity);
    }

    // -------------------------------------------------------------- Delete

    public function test_delete_requires_confirmation(): void
    {
        $event = Event::factory()->create();

        $this->get(route('organizer.events.delete', $event))->assertOk()->assertSee('cannot be undone');

        $this->from(route('organizer.events.delete', $event))
            ->delete(route('organizer.events.destroy', $event))
            ->assertRedirect(route('organizer.events.delete', $event))
            ->assertSessionHasErrors('confirm');

        $this->assertModelExists($event);
    }

    public function test_confirmed_delete_removes_event(): void
    {
        $event = Event::factory()->create();

        $this->delete(route('organizer.events.destroy', $event), ['confirm' => '1'])
            ->assertRedirect(route('organizer.events.index'))
            ->assertSessionHas('status');

        $this->assertModelMissing($event);
    }

    public function test_event_with_registrations_cannot_be_deleted(): void
    {
        $registration = Registration::factory()->create();
        $event = $registration->event;

        $this->delete(route('organizer.events.destroy', $event), ['confirm' => '1'])
            ->assertRedirect(route('organizer.events.show', $event))
            ->assertSessionHas('error');

        $this->assertModelExists($event);
        $this->assertModelExists($registration);
    }

    // ------------------------------------------------ Registration integrity

    public function test_registration_is_saved_and_seat_counter_increases(): void
    {
        $event = Event::factory()->published()->create(['capacity' => 5]);

        $this->post(route('registrations.store'), $this->registrationFor($event))
            ->assertRedirect(route('registrations.confirmation'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('registrations', ['event_id' => $event->id, 'email' => 'student@example.test']);
        $this->assertSame(1, $event->fresh()->registered_count);
    }

    public function test_duplicate_registration_is_rejected(): void
    {
        $event = Event::factory()->published()->create();
        Registration::factory()->for($event)->create(['email' => 'student@example.test']);

        $this->post(route('registrations.store'), $this->registrationFor($event))
            ->assertSessionHasErrors('email');

        $this->assertSame(1, Registration::query()->where('event_id', $event->id)->count());
        $this->assertSame(1, $event->fresh()->registered_count);
    }

    public function test_same_email_may_register_for_a_different_event(): void
    {
        $first = Event::factory()->published()->create();
        $second = Event::factory()->published()->create();
        Registration::factory()->for($first)->create(['email' => 'student@example.test']);

        $this->post(route('registrations.store'), $this->registrationFor($second))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('registrations', 2);
    }

    public function test_full_event_rejects_new_registration(): void
    {
        $event = Event::factory()->published()->create(['capacity' => 2]);
        Registration::factory()->count(2)->for($event)->create();

        $this->post(route('registrations.store'), $this->registrationFor($event))
            ->assertSessionHasErrors(['event_id' => 'Sorry, this event is full.']);

        $this->assertSame(2, Registration::query()->where('event_id', $event->id)->count());
        $this->assertSame(2, $event->fresh()->registered_count);
    }

    public function test_last_seat_can_be_taken(): void
    {
        $event = Event::factory()->published()->create(['capacity' => 2]);
        Registration::factory()->for($event)->create();

        $this->post(route('registrations.store'), $this->registrationFor($event))
            ->assertSessionHasNoErrors();

        $this->assertTrue($event->fresh()->isFull());
    }

    public function test_draft_event_rejects_registration(): void
    {
        $event = Event::factory()->draft()->create();

        $this->post(route('registrations.store'), $this->registrationFor($event))
            ->assertSessionHasErrors('event_id');

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_transaction_rolls_back_when_second_operation_fails(): void
    {
        $event = Event::factory()->published()->create(['capacity' => 5]);

        // Force operation 2 (saving the event's seat counter) to fail
        // after operation 1 (inserting the registration) has already run.
        Event::updating(function (): void {
            throw new RuntimeException('Forced failure for rollback test');
        });

        $this->post(route('registrations.store'), $this->registrationFor($event))
            ->assertStatus(500);

        // The registration insert was rolled back together with the failed update.
        $this->assertDatabaseCount('registrations', 0);
        $this->assertSame(0, (int) Event::query()->whereKey($event->id)->value('registered_count'));
    }

    // ------------------------------------------------ Database constraints

    public function test_database_unique_index_blocks_duplicates_even_without_validation(): void
    {
        $event = Event::factory()->create();
        $row = ['event_id' => $event->id, 'name' => 'A', 'email' => 'dup@example.test', 'attendance_mode' => 'online'];

        Registration::create($row);

        $this->expectException(UniqueConstraintViolationException::class);
        Registration::create($row);
    }

    public function test_database_foreign_key_blocks_deleting_event_with_registrations(): void
    {
        $registration = Registration::factory()->create();

        $this->expectException(QueryException::class);
        Event::query()->whereKey($registration->event_id)->delete();
    }

    public function test_registration_for_missing_event_is_blocked_by_foreign_key(): void
    {
        $this->expectException(QueryException::class);
        Registration::create([
            'event_id' => 99999,
            'name' => 'Orphan',
            'email' => 'orphan@example.test',
            'attendance_mode' => 'online',
        ]);
    }
}
