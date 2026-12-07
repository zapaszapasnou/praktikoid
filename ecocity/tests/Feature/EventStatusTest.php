<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Mail\EventCancelled;
use App\Models\Event;
use App\Models\EventStatusHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EventStatusTest extends TestCase
{
    use RefreshDatabase;

    public static function forbiddenTransitions(): iterable
    {
        foreach (EventStatus::cases() as $from) {
            foreach (EventStatus::cases() as $to) {
                if (! in_array($to, $from->transitions(), true)) {
                    yield "{$from->value} -> {$to->value}" => [$from, $to];
                }
            }
        }
    }

    /** Пункт 5, сценарии 10 и 11. */
    #[DataProvider('forbiddenTransitions')]
    public function test_forbidden_transition_is_rejected(EventStatus $from, EventStatus $to): void
    {
        $event = $this->makeEvent(['status' => $from]);

        $this->actingAs($this->admin())
            ->post("/events/{$event->id}/status", ['to' => $to->value, 'reason' => 'Достаточно длинная причина'])
            ->assertSessionHasErrors('status');

        $this->assertSame($from, $event->fresh()->status);
    }

    /** Пункт 6. */
    public function test_event_cannot_be_completed_before_it_ends(): void
    {
        $this->actingAs($this->admin())->post('/events/4/status', ['to' => 'completed'])->assertSessionHasErrors('status');
        $this->assertSame(EventStatus::RegistrationClosed, Event::findOrFail(4)->status);
    }

    /** Пункт 18. */
    public function test_cancellation_cancels_registrations_and_queues_mail(): void
    {
        Queue::fake();

        $this->actingAs($this->admin())
            ->post('/events/1/status', ['to' => 'cancelled', 'reason' => 'Штормовое предупреждение'])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, Event::findOrFail(1)->registrations()->where('status', '!=', RegistrationStatus::Cancelled)->count());
        Queue::assertPushed(SendQueuedMailable::class, fn ($job) => $job->mailable instanceof EventCancelled);
        Queue::assertPushed(SendQueuedMailable::class, 12);
    }

    /** Пункт 19, сценарий 13. */
    public function test_stale_form_does_not_overwrite_changes(): void
    {
        $event = Event::findOrFail(3);
        $local = fn ($date) => $date->copy()->setTimezone(config('ecocity.display_timezone'))->format('Y-m-d\TH:i');
        $form = [
            'title' => 'Первое изменение', 'direction_id' => $event->direction_id,
            'description' => str_repeat('Подробное описание. ', 5), 'location' => $event->location,
            'max_participants' => $event->max_participants, 'version' => $event->version,
            'starts_at' => $local($event->starts_at), 'ends_at' => $local($event->ends_at),
            'registration_starts_at' => $local($event->registration_starts_at),
            'registration_ends_at' => $local($event->registration_ends_at),
        ];
        $this->actingAs($this->admin());

        $this->put('/events/3', $form)->assertSessionHasNoErrors();
        $this->put('/events/3', ['title' => 'Второе изменение'] + $form)->assertSessionHasErrors('version');

        $this->assertSame('Первое изменение', $event->fresh()->title);
    }

    /** Пункт 20. */
    public function test_console_command_closes_registration_once(): void
    {
        Event::whereKey(3)->update(['registration_ends_at' => now()->subMinute()]);

        $this->artisan('events:close-registrations')->assertSuccessful();

        $this->assertSame(EventStatus::RegistrationClosed, Event::findOrFail(3)->status);
        $this->assertDatabaseHas('event_registrations', [
            'event_id' => 3, 'team_id' => $this->team('Зелёный патруль')->id,
            'status' => 'cancelled', 'cancel_reason' => __('ecocity.cancel_waitlist_expired'),
        ]);
        $this->assertSame(1, $this->user(1)->notifications()->where('data->url', '/events/3')->count());

        $history = EventStatusHistory::count();
        $this->artisan('events:close-registrations')->assertSuccessful();
        $this->assertSame($history, EventStatusHistory::count());
    }
}
