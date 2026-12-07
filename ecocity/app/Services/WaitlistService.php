<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\User;
use App\Notifications\EcoNotification;
use Illuminate\Support\Facades\Notification;

class WaitlistService
{
    /**
     * Раздел 8.3: переводит подходящие команды из листа ожидания (FIFO).
     * Вызывать внутри транзакции, где строка мероприятия уже заблокирована.
     */
    public function process(Event $event): void
    {
        if (! $event->acceptsRosterChanges()) {
            return;
        }

        $free = $event->max_participants - $event->occupiedSeats();
        $waiting = $event->registrations()->where('status', RegistrationStatus::Waitlist)
            ->whereRelation('team', fn ($q) => $q->whereNull('disbanded_at'))
            ->with('team')->orderBy('created_at')->orderBy('id')->get();

        foreach ($waiting as $registration) {
            // берём актуальный состав: срок регистрации могли продлить после изменений в команде
            $userIds = $registration->team->activeMembers()->pluck('user_id');
            $size = $userIds->count();

            // не подходит — сохраняет позицию, смотрим следующую
            if ($size > $free || $size < config('ecocity.min_team_size') || $this->overlaps($registration, $event)) {
                continue;
            }

            $registration->forceFill(['status' => RegistrationStatus::Confirmed])->save();
            $this->snapshot($registration, $userIds->all());
            $free -= $size;

            Notification::send(
                User::whereIn('id', $userIds)->get(),
                new EcoNotification(__('ecocity.notify.waitlist_confirmed', ['team' => $registration->team->name, 'event' => $event->title]), "/events/{$event->id}")
            );
        }
    }

    private function snapshot(EventRegistration $registration, array $userIds): void
    {
        $registration->members()->whereNotIn('user_id', $userIds)->delete();

        foreach (array_diff($userIds, $registration->members()->pluck('user_id')->all()) as $userId) {
            EventRegistrationMember::create(['event_registration_id' => $registration->id, 'user_id' => $userId]);
        }
    }

    private function overlaps(EventRegistration $registration, Event $event): bool
    {
        return EventRegistration::where('team_id', $registration->team_id)
            ->where('status', RegistrationStatus::Confirmed)
            ->where('event_id', '!=', $event->id)
            ->whereHas('event', fn ($q) => $q->where('status', '!=', 'cancelled')
                ->where('starts_at', '<', $event->ends_at)->where('ends_at', '>', $event->starts_at))
            ->exists();
    }
}
