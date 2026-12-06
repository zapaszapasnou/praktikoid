<?php

namespace App\Services;

use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\User;
use App\Support\Tx;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TeamInviteService
{
    private const TOKEN_LENGTH = 48;

    public function __construct(private TeamMembershipService $membership) {}

    /** Возвращает токен. Он нигде не сохраняется: в БД только SHA-256. */
    public function create(Team $team, User $captain): string
    {
        $token = Str::random(self::TOKEN_LENGTH);

        TeamInvite::create([
            'team_id' => $team->id,
            'created_by' => $captain->id,
            'token_hash' => $this->hash($token),
            'max_uses' => config('ecocity.invite_max_uses'),
            'expires_at' => now()->addHours(config('ecocity.invite_ttl_hours')),
        ]);

        return $token;
    }

    public function revoke(TeamInvite $invite): void
    {
        Tx::run(function () use ($invite) {
            if (TeamInvite::whereKey($invite->id)->whereNull('revoked_at')->update(['revoked_at' => now()])) {
                app(AuditService::class)->log(auth()->user(), 'invite.revoked', $invite, new: ['team_id' => $invite->team_id]);
            }
        });
    }

    /** Действующее приглашение или null (причина недействительности не раскрывается). */
    public function find(string $token): ?TeamInvite
    {
        $invite = TeamInvite::with('team')->where('token_hash', $this->hash($token))->first();

        return $invite && $invite->isUsable() && ! $invite->team->disbanded_at ? $invite : null;
    }

    public function accept(TeamInvite $invite, User $user): bool
    {
        return Tx::run(function () use ($invite, $user) {
            User::whereKey($user->id)->lockForUpdate()->first();
            $team = Team::whereKey($invite->team_id)->lockForUpdate()->firstOrFail();

            if ($team->disbanded_at) {
                return false;
            }
            $this->membership->ensureWithoutTeam($user);

            // атомарный инкремент: условие и увеличение счётчика в одном UPDATE
            $taken = TeamInvite::whereKey($invite->id)
                ->whereColumn('uses', '<', 'max_uses')
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->update(['uses' => DB::raw('uses + 1')]);

            if (! $taken) {
                return false;
            }

            // при отказе в join транзакция откатится вместе со счётчиком
            $this->membership->join($team, $user);

            return true;
        });
    }

    private function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
