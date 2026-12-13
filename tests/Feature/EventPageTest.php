<?php

namespace Tests\Feature;

use Tests\TestCase;

class EventPageTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function validRegistration(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Aina Test',
            'email' => 'aina@example.test',
            'event_id' => 1,
            'attendance_mode' => 'in_person',
            'terms' => '1',
        ], $overrides);
    }

    public function test_event_list_returns_200(): void
    {
        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('Campus Coding Night')
            ->assertSee('Green Campus Poster Fair')
            ->assertSee('Intro to Cloud Workshop');
    }

    public function test_known_event_detail_returns_200(): void
    {
        $this->get(route('events.show', 1))
            ->assertOk()
            ->assertSee('Campus Coding Night')
            ->assertSee('Computer Science Lab 2');
    }

    public function test_unknown_event_detail_returns_friendly_404(): void
    {
        $this->get('/events/999')
            ->assertNotFound()
            ->assertSee("We couldn't find that page", false);
    }

    public function test_non_numeric_event_id_returns_404(): void
    {
        $this->get('/events/abc')->assertNotFound();
    }

    public function test_invalid_registration_redirects_back_with_errors(): void
    {
        $response = $this->from(route('events.index'))->post(route('registrations.store'), [
            'name' => '',
            'email' => 'not-an-email',
            'event_id' => 999,
            'attendance_mode' => 'teleport',
        ]);

        $response->assertStatus(302)
            ->assertRedirect(route('events.index'))
            ->assertSessionHasErrors(['name', 'email', 'event_id', 'attendance_mode', 'terms'])
            ->assertSessionHasInput('email', 'not-an-email');

        // Invalid input must never reach the confirmation path.
        $this->assertNull(session('registration'));
    }

    public function test_valid_registration_shows_confirmation(): void
    {
        $this->post(route('registrations.store'), $this->validRegistration())
            ->assertRedirect(route('registrations.confirmation'))
            ->assertSessionHasNoErrors();

        $this->followingRedirects()
            ->post(route('registrations.store'), $this->validRegistration())
            ->assertOk()
            ->assertSee('Registration received')
            ->assertSee('Campus Coding Night');
    }

    public function test_confirmation_without_a_registration_redirects_home(): void
    {
        $this->get(route('registrations.confirmation'))
            ->assertRedirect(route('events.index'));
    }

    public function test_user_input_is_escaped_in_blade_output(): void
    {
        $this->followingRedirects()
            ->post(route('registrations.store'), $this->validRegistration([
                'name' => '<script>alert(1)</script>',
            ]))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }
}
