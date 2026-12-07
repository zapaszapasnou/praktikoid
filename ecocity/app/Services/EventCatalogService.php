<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class EventCatalogService
{
    public function query(array $f, bool $withDrafts, ?int $captainTeamId): Builder
    {
        $q = Event::query()->withSeats()->with('direction');

        if (! $withDrafts) {
            $q->where('status', '!=', EventStatus::Draft);
        }
        if ($captainTeamId) {
            $q->with(['registrations' => fn ($r) => $r->where('team_id', $captainTeamId)->orderBy('id')]);
        }
        if (filled($f['direction'] ?? null)) {
            $q->where('direction_id', $f['direction']);
        }
        if (filled($f['status'] ?? null)) {
            $q->where('status', $f['status']);
        }

        // границы дня в часовом поясе отображения, в БД — UTC
        $day = fn (string $date) => Carbon::createFromFormat('!Y-m-d', $date, config('ecocity.display_timezone'));
        if (filled($f['from'] ?? null)) {
            $q->where('starts_at', '>=', $day($f['from'])->utc());
        }
        if (filled($f['to'] ?? null)) {
            $q->where('starts_at', '<', $day($f['to'])->addDay()->utc());
        }
        if (filled($f['q'] ?? null)) {
            $like = '%'.addcslashes(trim($f['q']), '%_\\').'%';
            $q->where(fn (Builder $w) => $w->where('title', 'like', $like)->orWhere('location', 'like', $like));
        }
        if ($f['free'] ?? false) {
            $q->whereRaw('events.max_participants > '.Event::OCCUPIED_SQL);
        }

        if (($f['sort'] ?? null) === 'seats') {
            return $q->orderByDesc('free_seats')->orderBy('starts_at')->orderBy('id');
        }

        // ближайшие предстоящие, затем прошедшие в обратном порядке
        $now = now();

        return $q->orderByRaw('(starts_at >= ?) desc', [$now])
            ->orderByRaw('case when starts_at >= ? then starts_at end asc', [$now])
            ->orderByDesc('starts_at')->orderBy('id');
    }
}
