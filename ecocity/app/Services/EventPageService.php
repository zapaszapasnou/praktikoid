<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;

/** Данные страницы /events/{id}. */
class EventPageService
{
    public function __construct(
        private EventStatusService $statuses,
        private EventRegistrationService $registrations,
        private AttendanceService $attendance,
    ) {}

    public function data(Event $event, ?User $user): array
    {
        $isAdmin = $user?->role === UserRole::Admin;
        $event = Event::withSeats()->with('direction')->findOrFail($event->id);

        $data = [
            'event' => $event,
            'isAdmin' => $isAdmin,
            'confirmed' => $event->registrations()->where('status', RegistrationStatus::Confirmed)
                ->with('team')->withCount('members')->orderBy('id')->get(),
            'waitlistLength' => $event->registrations()->where('status', RegistrationStatus::Waitlist)->count(),
        ];

        if ($isAdmin) {
            $data['transitions'] = $this->statuses->available($event);
            $data['registrations'] = $event->registrations()->with('team', 'members.user')->orderBy('id')->get();
            $data['history'] = $event->statusHistory()->with('user')->orderBy('created_at')->orderBy('id')->get();
            $data['attendanceEditable'] = $this->attendance->editable($event);
        } elseif ($user) {
            $data += $this->teamState($event, $user);
        }

        return $data;
    }

    private function teamState(Event $event, User $user): array
    {
        $membership = $user->memberships()->whereNull('left_at')->with('team')->first();

        if (! $membership) {
            return ['membership' => null];
        }

        $latest = $event->registrations()->where('team_id', $membership->team_id)->with('members')->latest('id')->first();
        $own = $latest && $latest->status !== RegistrationStatus::Cancelled ? $latest : null;
        $state = ['membership' => $membership, 'own' => $own, 'latest' => $latest];

        if ($own?->status === RegistrationStatus::Waitlist) {
            $state['position'] = $this->position($event, $own);
        }
        if ($membership->is_captain && ! $own) {
            $state['blocker'] = $this->registrations->blocker($membership->team, $event);
            $state['size'] = $membership->team->activeMembers()->count();
        }

        return $state;
    }

    private function position(Event $event, EventRegistration $own): int
    {
        return 1 + $event->registrations()->where('status', RegistrationStatus::Waitlist)
            ->where(fn ($q) => $q->where('created_at', '<', $own->created_at)
                ->orWhere(fn ($w) => $w->where('created_at', $own->created_at)->where('id', '<', $own->id)))
            ->count();
    }
}
