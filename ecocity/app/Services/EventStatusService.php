<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Mail\EventCancelled;
use App\Models\Event;
use App\Models\EventStatusHistory;
use App\Models\User;
use App\Notifications\EcoNotification;
use App\Support\Tx;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class EventStatusService
{
    public function __construct(private StatsService $stats, private WaitlistService $waitlist, private AuditService $audit) {}

    /**
     * Переходы, условия которых выполняются сейчас (для формы администратора).
     *
     * @return list<EventStatus>
     */
    public function available(Event $event): array
    {
        return array_values(array_filter($event->status->transitions(), fn (EventStatus $to) => $this->obstacle($event, $to) === null));
    }

    /** $actor = null — переход выполняет система. */
    public function change(Event $event, EventStatus $to, ?User $actor, ?string $reason = null): void
    {
        Tx::run(function () use ($event, $to, $actor, $reason) {
            $locked = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $this->apply($locked, $to, $actor, $reason);
        });

        $this->stats->forget();
    }

    /** Закрывает регистрацию там, где период истёк. Идемпотентно. */
    public function closeExpired(): int
    {
        $closed = 0;
        $ids = Event::where('status', EventStatus::RegistrationOpen)->where('registration_ends_at', '<=', now())->pluck('id');

        foreach ($ids as $id) {
            $closed += (int) Tx::run(function () use ($id) {
                $event = Event::whereKey($id)->lockForUpdate()->first();

                // пока ждали блокировку, статус или срок могли измениться
                if (! $event || $event->status !== EventStatus::RegistrationOpen || $event->registration_ends_at->isFuture()) {
                    return false;
                }
                $this->apply($event, EventStatus::RegistrationClosed, null, null);

                return true;
            });
        }

        if ($closed) {
            $this->stats->forget();
        }

        return $closed;
    }

    private function apply(Event $event, EventStatus $to, ?User $actor, ?string $reason): void
    {
        $from = $event->status;

        if ($error = $this->obstacle($event, $to)) {
            throw ValidationException::withMessages(['status' => $error]);
        }

        $event->forceFill([
            'status' => $to,
            'version' => $event->version + 1,
            'cancel_reason' => $to === EventStatus::Cancelled ? $reason : $event->cancel_reason,
        ])->save();

        $history = new EventStatusHistory(['event_id' => $event->id, 'user_id' => $actor?->id, 'reason' => $reason, 'created_at' => now()]);
        $history->forceFill(['from_status' => $from, 'to_status' => $to])->save();

        $this->audit->log($actor, 'event.status', $event, ['status' => $from->value], ['status' => $to->value, 'reason' => $reason]);

        match ($to) {
            EventStatus::RegistrationClosed => $this->expireWaitlist($event),
            EventStatus::Cancelled => $this->cancelRegistrations($event, $reason),
            EventStatus::RegistrationOpen => $this->waitlist->process($event),
            default => null,
        };
    }

    /** Текст причины, по которой переход невозможен, или null. */
    private function obstacle(Event $event, EventStatus $to): ?string
    {
        $from = $event->status;

        if (! in_array($to, $from->transitions(), true)) {
            return __('ecocity.bad_transition', ['from' => $from->label(), 'to' => $to->label()]);
        }

        return match (true) {
            $from === EventStatus::Draft && $to === EventStatus::RegistrationOpen && ! $event->registration_ends_at->isFuture() => __('ecocity.open_needs_future_end'),
            $from === EventStatus::RegistrationOpen && $to === EventStatus::Draft && $event->registrations()->exists() => __('ecocity.draft_has_registrations'),
            $from === EventStatus::RegistrationClosed && $to === EventStatus::RegistrationOpen
                && (! $event->starts_at->isFuture() || ! $event->registration_ends_at->isFuture()) => __('ecocity.reopen_needs_extension'),
            $to === EventStatus::Completed && $event->ends_at->isFuture() => __('ecocity.complete_before_end'),
            default => null,
        };
    }

    private function expireWaitlist(Event $event): void
    {
        $waiting = $event->registrations()->where('status', RegistrationStatus::Waitlist)->with('team.captainMembership.user')->get();

        foreach ($waiting as $registration) {
            $registration->forceFill(['status' => RegistrationStatus::Cancelled, 'cancel_reason' => __('ecocity.cancel_waitlist_expired')])->save();
            $registration->team->captainMembership?->user->notify(new EcoNotification(
                __('ecocity.notify.waitlist_expired', ['team' => $registration->team->name, 'event' => $event->title]), "/events/{$event->id}"
            ));
        }
    }

    private function cancelRegistrations(Event $event, ?string $reason): void
    {
        $active = $event->registrations()->where('status', '!=', RegistrationStatus::Cancelled)->with('members.user')->get();
        $users = $active->flatMap->members->map->user->unique('id')->values();

        foreach ($active as $registration) {
            $registration->forceFill(['status' => RegistrationStatus::Cancelled, 'cancel_reason' => __('ecocity.cancel_event')])->save();
        }

        Notification::send($users, new EcoNotification(
            __('ecocity.notify.event_cancelled', ['event' => $event->title, 'reason' => $reason]), "/events/{$event->id}"
        ));

        foreach ($users as $user) {
            Mail::to($user->email)->queue((new EventCancelled($user->name, $event->title, (string) $reason))->afterCommit());
        }
    }
}
