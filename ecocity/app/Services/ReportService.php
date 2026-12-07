<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Models\Direction;
use App\Models\Event;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Отчёты раздела 10. Все показатели за период считаются агрегирующими SQL-запросами. */
class ReportService
{
    /** Сводка по направлениям; период — по дате начала мероприятия. */
    public function byDirection(CarbonInterface $from, CarbonInterface $to): Collection
    {
        $statuses = $this->events($from, $to)
            ->selectRaw('e.direction_id, e.status, count(*) as total')
            ->groupBy('e.direction_id', 'e.status')
            ->get()->groupBy('direction_id');

        $people = $this->confirmed($this->events($from, $to))
            ->selectRaw("e.direction_id,
                count(distinct r.team_id) as teams,
                count(distinct m.user_id) as participants,
                round(100 * sum(case when e.status = 'completed' and m.attended = 1 then 1 else 0 end)
                    / nullif(sum(case when e.status = 'completed' then 1 else 0 end), 0), 1) as attendance")
            ->groupBy('e.direction_id')
            ->get()->keyBy('direction_id');

        $seats = $this->confirmed(DB::table('events as e'))
            ->selectRaw('e.id as event_id, count(*) as seats')
            ->groupBy('e.id');

        // черновики и отменённые в среднюю заполняемость не входят
        $fill = $this->events($from, $to)
            ->leftJoinSub($seats, 's', 's.event_id', '=', 'e.id')
            ->whereNotIn('e.status', ['draft', 'cancelled'])
            ->selectRaw('e.direction_id, round(avg(coalesce(s.seats, 0) / e.max_participants) * 100, 1) as fill')
            ->groupBy('e.direction_id')
            ->pluck('fill', 'direction_id');

        return Direction::orderBy('name')->get()->map(fn (Direction $d) => [
            'name' => $d->name,
            'statuses' => ($statuses[$d->id] ?? collect())->pluck('total', 'status')->all(),
            'teams' => $people[$d->id]->teams ?? 0,
            'participants' => $people[$d->id]->participants ?? 0,
            'fill' => $fill[$d->id] ?? null,
            'attendance' => $people[$d->id]->attendance ?? null,
        ]);
    }

    /** Топ-10 по числу посещённых завершённых мероприятий. */
    public function topVolunteers(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return $this->confirmed($this->events($from, $to))
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('e.status', 'completed')
            ->where('m.attended', 1)
            ->selectRaw('u.id, u.name, count(distinct e.id) as visits')
            ->groupBy('u.id', 'u.name')
            ->orderByDesc('visits')->orderBy('u.name')->orderBy('u.id')
            ->limit(10)
            ->get();
    }

    /** @return array{registrations: Collection, totals: array<string, int|float|string>} */
    public function event(Event $event): array
    {
        $registrations = $event->registrations()
            ->where('status', RegistrationStatus::Confirmed)
            ->with(['team', 'members.user'])
            ->orderBy('id')->get();

        $members = $registrations->flatMap->members;
        $completed = $event->status->value === 'completed';
        $present = $members->filter(fn ($m) => (bool) $m->attended)->count();

        return [
            'registrations' => $registrations,
            'totals' => [
                'Команд' => $registrations->count(),
                'Участников' => $members->count(),
                'Лимит участников' => $event->max_participants,
                'Заполняемость, %' => round($members->count() / $event->max_participants * 100, 1),
                'Присутствовали' => $completed ? $present : '—',
                'Присутствие, %' => $completed && $members->count() ? round($present / $members->count() * 100, 1) : '—',
            ],
        ];
    }

    private function events(CarbonInterface $from, CarbonInterface $to): Builder
    {
        return DB::table('events as e')->whereBetween('e.starts_at', [$from, $to]);
    }

    /** Присоединяет подтверждённые регистрации (r) и их участников (m). */
    private function confirmed(Builder $query): Builder
    {
        return $query
            ->join('event_registrations as r', fn ($j) => $j->on('r.event_id', '=', 'e.id')->where('r.status', 'confirmed'))
            ->join('event_registration_members as m', 'm.event_registration_id', '=', 'r.id');
    }
}
