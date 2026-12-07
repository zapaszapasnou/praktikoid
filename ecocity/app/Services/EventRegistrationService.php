<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\Team;
use App\Models\User;
use App\Notifications\EcoNotification;
use App\Support\Dates;
use App\Support\Tx;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Разделы 8.1–8.3. Порядок блокировок: команда → мероприятие.
 * Все проверки выполняются повторно внутри транзакции.
 */
class EventRegistrationService
{
    public function __construct(private TeamMembershipService $teams, private WaitlistService $waitlist) {}

    public function register(Event $event, User $captain): void
    {
        $this->create($event, $captain, RegistrationStatus::Confirmed);
    }

    public function joinWaitlist(Event $event, User $captain): void
    {
        $this->create($event, $captain, RegistrationStatus::Waitlist);
    }

    /** Причина, по которой команда не может подать регистрацию (без учёта мест), или null. */
    public function blocker(Team $team, Event $event): ?string
    {
        if ($closed = $this->periodError($event)) {
            return $closed;
        }
        if ($event->registrations()->where('team_id', $team->id)->where('status', '!=', RegistrationStatus::Cancelled)->exists()) {
            return __('ecocity.already_registered', ['team' => $team->name]);
        }

        $min = config('ecocity.min_team_size');
        if ($team->activeMembers()->count() < $min) {
            return __('ecocity.team_too_small', ['min' => $min]);
        }

        // действующие регистрации (включая лист ожидания) не должны пересекаться по времени
        $overlap = EventRegistration::with('event')->where('team_id', $team->id)
            ->where('status', '!=', RegistrationStatus::Cancelled)
            ->whereHas('event', fn ($q) => $q->where('id', '!=', $event->id)->where('status', '!=', EventStatus::Cancelled)
                ->where('starts_at', '<', $event->ends_at)->where('ends_at', '>', $event->starts_at))
            ->first();

        return $overlap ? __('ecocity.time_overlap', ['team' => $team->name, 'event' => $overlap->event->title]) : null;
    }

    /** Отмена регистрации или выход из листа ожидания капитаном. */
    public function cancel(EventRegistration $registration): void
    {
        Tx::run(function () use ($registration) {
            $this->teams->lockTeam($registration->team);
            $event = $this->lockEvent($registration->event_id);
            $registration = $this->lockActive($registration);

            if (! $event->acceptsRosterChanges()) {
                $this->fail(__('ecocity.registration_closed', ['event' => $event->title]));
            }

            $registration->forceFill(['status' => RegistrationStatus::Cancelled, 'cancel_reason' => __('ecocity.cancel_by_team')])->save();
            $this->waitlist->process($event);
        });
    }

    /** Исключение команды администратором с обязательной причиной. */
    public function exclude(EventRegistration $registration, string $reason): void
    {
        Tx::run(function () use ($registration, $reason) {
            $event = $this->lockEvent($registration->event_id);
            $registration = $this->lockActive($registration);

            if (in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true)) {
                $this->fail(__('ecocity.registrations_frozen'));
            }

            $users = User::whereIn('id', $registration->members()->pluck('user_id'))->get();
            $registration->forceFill([
                'status' => RegistrationStatus::Cancelled,
                'cancel_reason' => __('ecocity.cancel_by_admin', ['reason' => $reason]),
            ])->save();

            Notification::send($users, new EcoNotification(
                __('ecocity.notify.excluded', ['team' => $registration->team->name, 'event' => $event->title, 'reason' => $reason]), "/events/{$event->id}"
            ));

            // при закрытой регистрации очередь уже пуста, метод ничего не сделает
            $this->waitlist->process($event);
        });
    }

    private function create(Event $event, User $captain, RegistrationStatus $status): void
    {
        Tx::run(function () use ($event, $captain, $status) {
            $teamId = $captain->memberships()->whereNull('left_at')->where('is_captain', true)->value('team_id')
                ?? $this->fail(__('ecocity.not_captain'));
            $team = $this->teams->lockTeam(Team::findOrFail($teamId));

            // капитанство могли передать, пока ждали блокировку
            if (! $team->activeMembers()->where('user_id', $captain->id)->where('is_captain', true)->exists()) {
                $this->fail(__('ecocity.not_captain'));
            }

            $event = $this->lockEvent($event->id);

            if ($error = $this->blocker($team, $event)) {
                $this->fail($error);
            }

            $userIds = $team->activeMembers()->pluck('user_id');
            $free = max(0, $event->max_participants - $event->occupiedSeats());
            $fits = $userIds->count() <= $free;

            if ($status === RegistrationStatus::Confirmed && ! $fits) {
                $this->fail(__('ecocity.no_seats', ['required' => $userIds->count(), 'available' => $free]));
            }
            if ($status === RegistrationStatus::Waitlist && $fits) {
                $this->fail(__('ecocity.seats_available'));
            }

            $registration = new EventRegistration(['event_id' => $event->id, 'team_id' => $team->id]);
            $registration->forceFill(['status' => $status]);

            try {
                $registration->save();
            } catch (UniqueConstraintViolationException) {
                $this->fail(__('ecocity.already_registered', ['team' => $team->name]));
            }

            foreach ($userIds as $userId) {
                EventRegistrationMember::create(['event_registration_id' => $registration->id, 'user_id' => $userId]);
            }

            if ($status === RegistrationStatus::Confirmed) {
                Notification::send(User::whereIn('id', $userIds)->get(), new EcoNotification(
                    __('ecocity.notify.registered', ['team' => $team->name, 'event' => $event->title]), "/events/{$event->id}"
                ));
            }
        });
    }

    private function periodError(Event $event): ?string
    {
        if ($event->status === EventStatus::RegistrationOpen && $event->registration_starts_at->isFuture()) {
            return __('ecocity.registration_not_started', ['event' => $event->title, 'datetime' => Dates::format($event->registration_starts_at)]);
        }

        // время проверяется при каждой операции, даже если планировщик не запущен
        return $event->acceptsRosterChanges() ? null : __('ecocity.registration_closed', ['event' => $event->title]);
    }

    private function lockEvent(int $id): Event
    {
        return Event::where('id', $id)->lockForUpdate()->firstOrFail();
    }

    private function lockActive(EventRegistration $registration): EventRegistration
    {
        $locked = EventRegistration::with('team')->whereKey($registration->id)->lockForUpdate()->firstOrFail();

        if ($locked->status === RegistrationStatus::Cancelled) {
            $this->fail(__('ecocity.registration_already_cancelled'));
        }

        return $locked;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['registration' => $message]);
    }
}
