<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistrationMember;
use App\Support\Tx;
use Illuminate\Validation\ValidationException;

/** Раздел 8.6: отметка присутствия по снимку состава. */
class AttendanceService
{
    public function __construct(private StatsService $stats, private AuditService $audit) {}

    public function editable(Event $event): bool
    {
        return $event->status === EventStatus::Completed
            && now()->lte($event->ends_at->copy()->addDays(config('ecocity.attendance_edit_days')));
    }

    /** @param list<int> $present id строк event_registration_members */
    public function save(Event $event, array $present): void
    {
        Tx::run(function () use ($event, $present) {
            $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            if (! $this->editable($event)) {
                throw ValidationException::withMessages(['attendance' => __('ecocity.attendance_closed', ['days' => config('ecocity.attendance_edit_days')])]);
            }

            // чужие id из запроса отсекаются этим условием
            $members = fn () => EventRegistrationMember::whereHas('registration', fn ($q) => $q
                ->where('event_id', $event->id)->where('status', RegistrationStatus::Confirmed));

            // id участника => отметка, до и после сохранения
            $before = $members()->pluck('attended', 'id')->all();

            $members()->whereIn('id', $present)->update(['attended' => true]);
            $members()->whereNotIn('id', $present)->update(['attended' => false]);

            $this->audit->log(auth()->user(), 'attendance.updated', $event,
                ['attended' => $before], ['attended' => $members()->pluck('attended', 'id')->all()]);
        });

        $this->stats->forget();
    }
}
