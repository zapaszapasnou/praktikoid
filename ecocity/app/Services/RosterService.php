<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\Team;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Раздел 8.4: влияние изменения состава команды на её регистрации.
 * Все методы вызываются внутри транзакции при заблокированной строке команды.
 */
class RosterService
{
    public function __construct(private WaitlistService $waitlist) {}

    /** Выполняет изменение состава и синхронизирует регистрации; при нарушении правил всё откатывается. */
    public function change(Team $team, Closure $mutate): void
    {
        $registrations = $this->affected($team);

        // закрытая регистрация запрещает любое изменение состава
        $this->ensureNotFrozen($registrations);

        $mutate();

        $current = $team->activeMembers()->pluck('user_id');
        $min = config('ecocity.min_team_size');

        foreach ($registrations as $registration) {
            $event = $registration->event;

            if (! $event->acceptsRosterChanges()) {
                continue;
            }

            $snapshot = $registration->members()->pluck('user_id');
            $added = $current->diff($snapshot);
            $removed = $snapshot->diff($current);

            if ($registration->status === RegistrationStatus::Confirmed) {
                $available = max(0, $event->max_participants - $event->occupiedSeats());

                if ($current->count() > $snapshot->count() && $added->count() - $removed->count() > $available) {
                    $this->fail('roster_limit', ['event' => $event->title, 'available' => $available, 'required' => $added->count() - $removed->count()]);
                }
                if ($removed->isNotEmpty() && $current->count() < $min) {
                    $this->fail('roster_min', ['event' => $event->title, 'min' => $min]);
                }
            }

            $registration->members()->whereIn('user_id', $removed)->delete();
            foreach ($added as $userId) {
                EventRegistrationMember::create(['event_registration_id' => $registration->id, 'user_id' => $userId]);
            }
        }

        $this->processWaitlists($registrations);
    }

    /** Расформирование команды: действующие регистрации на открытые мероприятия отменяются. */
    public function cancelAll(Team $team, Closure $mutate): void
    {
        $registrations = $this->affected($team);
        $this->ensureNotFrozen($registrations);

        $mutate();

        foreach ($registrations as $registration) {
            $event = $registration->event;

            if (in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true)) {
                continue;
            }

            $registration->forceFill(['status' => RegistrationStatus::Cancelled, 'cancel_reason' => __('ecocity.cancel_by_team')])->save();
        }

        $this->processWaitlists($registrations);
    }

    /**
     * Действующие регистрации команды с заблокированными мероприятиями (по возрастанию id).
     *
     * @return Collection<int, EventRegistration>
     */
    private function affected(Team $team): Collection
    {
        $eventIds = $team->registrations()->where('status', '!=', RegistrationStatus::Cancelled)->pluck('event_id');

        if ($eventIds->isEmpty()) {
            return collect();
        }

        $events = Event::whereIn('id', $eventIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        // перечитываем после блокировки: статус регистрации мог измениться (лист ожидания)
        return $team->registrations()->where('status', '!=', RegistrationStatus::Cancelled)
            ->whereIn('event_id', $events->keys())->orderBy('event_id')->get()
            ->each(fn (EventRegistration $r) => $r->setRelation('event', $events[$r->event_id]));
    }

    private function ensureNotFrozen(Collection $registrations): void
    {
        $frozen = $registrations->first(fn (EventRegistration $r) => $r->status === RegistrationStatus::Confirmed && $r->event->rosterFrozen());

        if ($frozen) {
            $this->fail('roster_closed', ['event' => $frozen->event->title]);
        }
    }

    private function processWaitlists(Collection $registrations): void
    {
        foreach ($registrations as $registration) {
            $this->waitlist->process($registration->event);
        }
    }

    private function fail(string $message, array $replace): never
    {
        throw ValidationException::withMessages(['roster' => __("ecocity.$message", $replace)]);
    }
}
