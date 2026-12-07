<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function assertStatus(Event $event, string $team, string $status): void
    {
        $this->assertDatabaseHas('event_registrations', ['event_id' => $event->id, 'team_id' => $this->team($team)->id, 'status' => $status]);
    }

    /** Пункт 7. */
    public function test_not_enough_seats(): void
    {
        $event = $this->makeEvent(['max_participants' => 6]);
        $this->actingAs($this->user(1))->post("/events/{$event->id}/registrations")->assertSessionHasNoErrors();
        $this->actingAs($this->user(21))->post("/events/{$event->id}/registrations")->assertSessionHasErrors('registration');

        $this->assertSame(5, $event->occupiedSeats());
    }

    /** Пункт 8, сценарий 3. */
    public function test_time_overlap(): void
    {
        $this->actingAs($this->user(1))->post('/events/2/registrations')->assertSessionHasErrors('registration');
    }

    /** Пункт 9, сценарий 8. */
    public function test_team_is_too_small(): void
    {
        $this->actingAs($this->user(26))->post('/events/1/registrations')->assertSessionHasErrors('registration');
    }

    /** Сценарий 20. */
    public function test_min_team_size_comes_from_config(): void
    {
        config(['ecocity.min_team_size' => 4]);
        $event = $this->makeEvent();

        $this->actingAs($this->user(21))->post("/events/{$event->id}/registrations")->assertSessionHasErrors('registration');
    }

    /** Пункт 10. */
    public function test_registration_after_period_end_without_scheduler(): void
    {
        $event = $this->makeEvent(['registration_ends_at' => now()->subMinute()]);

        $this->actingAs($this->user(1))->post("/events/{$event->id}/registrations")->assertSessionHasErrors('registration');
        $this->assertSame(0, $event->registrations()->count());
    }

    /** Пункт 11, сценарий 4. */
    public function test_cancellation_promotes_waitlisted_team(): void
    {
        $registration = EventRegistration::where('event_id', 3)->where('team_id', $this->team('Эко-десант')->id)->firstOrFail();

        $this->actingAs($this->user(13))->delete("/registrations/{$registration->id}")->assertSessionHasNoErrors();

        $this->assertStatus(Event::findOrFail(3), 'Зелёный патруль', 'confirmed');
        $this->assertGreaterThan(0, $this->user(2)->notifications()->where('data->url', '/events/3')->count());
    }

    /** Пункт 11: не поместившаяся команда сохраняет позицию. */
    public function test_waitlist_skips_team_that_does_not_fit(): void
    {
        $event = $this->makeEvent(['max_participants' => 10]);
        $this->actingAs($this->user(13))->post("/events/{$event->id}/registrations")->assertSessionHasNoErrors();

        foreach ([6, 1, 21] as $captain) {
            $this->actingAs($this->user($captain))->post("/events/{$event->id}/waitlist")->assertSessionHasNoErrors();
        }
        $registration = $event->registrations()->where('team_id', $this->team('Эко-десант')->id)->firstOrFail();
        $this->actingAs($this->user(13))->delete("/registrations/{$registration->id}")->assertSessionHasNoErrors();

        $this->assertStatus($event, 'Чистый берег', 'confirmed');
        $this->assertStatus($event, 'Зелёный патруль', 'waitlist');
        $this->assertStatus($event, 'Листопад', 'confirmed');
    }
}
