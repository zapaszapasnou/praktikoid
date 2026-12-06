<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventRegistrationMember;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class StatsService
{
    private const KEY = 'ecocity.stats';

    public function get(): array
    {
        return Cache::remember(self::KEY, now()->addMinutes(config('ecocity.stats_cache_minutes')), fn () => [
            'волонтёров на платформе' => User::where('role', 'user')->where('is_blocked', false)->count(),
            'активных команд' => Team::whereNull('disbanded_at')->count(),
            'завершённых мероприятий' => Event::where('status', 'completed')->count(),
            'участий в уборках' => EventRegistrationMember::where('attended', true)
                ->whereRelation('registration.event', 'status', 'completed')->count(),
        ]);
    }

    /** Вызывать при смене статуса мероприятия и сохранении отметок присутствия. */
    public function forget(): void
    {
        Cache::forget(self::KEY);
    }
}
