<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Models\Team;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class TeamDirectoryService
{
    public function query(array $f, bool $mayShowDisbanded): Builder
    {
        $q = Team::query()
            ->with('captainMembership.user')
            ->withCount([
                'activeMembers as members_count',
                'registrations as confirmed_count' => fn ($r) => $r->where('status', RegistrationStatus::Confirmed),
            ]);

        if (! ($mayShowDisbanded && ($f['disbanded'] ?? false))) {
            $q->whereNull('disbanded_at');
        }
        if (filled($f['q'] ?? null)) {
            $q->where('name', 'like', '%'.addcslashes(Str::squish($f['q']), '%_\\').'%');
        }
        if ($f['free'] ?? false) {
            $q->whereNull('disbanded_at')->has('activeMembers', '<', config('ecocity.max_team_size'));
        }

        $column = ($f['sort'] ?? 'name') === 'members' ? 'members_count' : 'name';

        return $q->orderBy($column, $f['dir'] ?? 'asc')->orderBy('id');
    }
}
