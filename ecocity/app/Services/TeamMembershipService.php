<?php

namespace App\Services;

use App\Enums\LeaveReason;
use App\Enums\TeamApplicationStatus;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Notifications\EcoNotification;
use App\Support\Tx;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class TeamMembershipService
{
    public function __construct(private RosterService $roster) {}

    public function create(User $user, string $name, ?string $description): Team
    {
        return Tx::run(function () use ($user, $name, $description) {
            $this->lockUser($user);
            $this->ensureWithoutTeam($user);

            try {
                $team = Team::create(['name' => $name, 'description' => $description]);
            } catch (UniqueConstraintViolationException) {
                $this->fail('name', 'team_name_taken');
            }

            $this->addMember($team, $user, captain: true);
            $this->cancelPendingApplications($user);

            return $team;
        });
    }

    /** Вступление по одобренной заявке или приглашению. Вызывать только внутри транзакции. */
    public function join(Team $team, User $user): void
    {
        $this->lockUser($user);
        $team = $this->lockTeam($team);

        if ($user->is_blocked) {
            $this->fail('team', 'applicant_blocked');
        }
        $this->ensureWithoutTeam($user);

        $max = config('ecocity.max_team_size');
        if ($team->activeMembers()->count() >= $max) {
            $this->fail('team', 'team_full', ['team' => $team->name, 'max' => $max]);
        }

        $this->roster->change($team, fn () => $this->addMember($team, $user));
        $this->cancelPendingApplications($user);
    }

    public function leave(Team $team, User $user): void
    {
        Tx::run(function () use ($team, $user) {
            $this->lockUser($user);
            $team = $this->lockTeam($team);
            $member = $team->activeMembers()->where('user_id', $user->id)->first() ?? $this->fail('team', 'member_gone');

            $this->end($team, $member, LeaveReason::Left);
        });
    }

    /** Исключение участника капитаном. */
    public function remove(Team $team, TeamMember $member, User $captain): void
    {
        Tx::run(function () use ($team, $member, $captain) {
            $user = $member->user;
            $this->lockUser($user);
            $team = $this->lockTeam($team);
            $this->ensureCaptain($team, $captain);

            $member = $team->activeMembers()->whereKey($member->id)->first() ?? $this->fail('team', 'member_gone');
            if ($member->user_id === $captain->id) {
                $this->fail('team', 'remove_self');
            }

            $this->end($team, $member, LeaveReason::RemovedByCaptain);
            $user->notify(new EcoNotification(__('ecocity.notify.removed', ['team' => $team->name]), "/teams/{$team->id}"));
        });
    }

    public function transferCaptaincy(Team $team, User $captain, int $memberId): void
    {
        Tx::run(function () use ($team, $captain, $memberId) {
            $team = $this->lockTeam($team);
            $old = $this->ensureCaptain($team, $captain);
            $new = $team->activeMembers()->whereKey($memberId)->first() ?? $this->fail('member_id', 'member_gone');

            if ($new->is($old)) {
                $this->fail('member_id', 'transfer_self');
            }

            // сначала снимаем старого капитана: в БД уникален captain_team_id
            $old->forceFill(['is_captain' => false])->save();
            $new->forceFill(['is_captain' => true])->save();

            Notification::send(
                User::whereIn('id', $team->activeMembers()->pluck('user_id'))->get(),
                new EcoNotification(__('ecocity.notify.captain', ['team' => $team->name, 'name' => $new->user->name]), "/teams/{$team->id}")
            );
        });
    }

    /**
     * Исключение из команды при блокировке (разделы 6.5 и 8.4).
     * Вызывать только внутри транзакции, строка пользователя должна быть уже заблокирована.
     */
    public function removeForBlock(User $user): void
    {
        $teamId = $user->memberships()->whereNull('left_at')->value('team_id');

        if (! $teamId) {
            return;
        }

        $team = $this->lockTeam(Team::findOrFail($teamId));
        $member = $team->activeMembers()->where('user_id', $user->id)->first();

        if ($member) {
            $this->end($team, $member, LeaveReason::Blocked);
        }
    }

    /** Единая точка прекращения членства: выход, исключение, блокировка. */
    private function end(Team $team, TeamMember $member, LeaveReason $reason): void
    {
        $alone = ! $team->activeMembers()->whereKeyNot($member->id)->exists();

        if ($member->is_captain && ! $alone) {
            $this->fail('reason', 'captain_leave');
        }

        $close = fn () => $member->update(['left_at' => now(), 'leave_reason' => $reason->value]);

        if ($alone) {
            $this->disband($team, $close);
        } else {
            $this->roster->change($team, $close);
        }
    }

    /** Расформирование: регистрации отменяются, заявки аннулируются, приглашения отзываются. */
    private function disband(Team $team, \Closure $closeMembership): void
    {
        $this->roster->cancelAll($team, function () use ($team, $closeMembership) {
            $closeMembership();
            $team->forceFill(['disbanded_at' => now()])->save();
        });

        $pending = $team->applications()->where('status', TeamApplicationStatus::Pending)->with('user')->get();
        foreach ($pending as $application) {
            $application->forceFill(['status' => TeamApplicationStatus::Cancelled, 'reviewed_at' => now()])->save();
            $application->user->notify(new EcoNotification(__('ecocity.notify.application_cancelled', ['team' => $team->name])));
        }

        $team->invites()->whereNull('revoked_at')->update(['revoked_at' => now()]);
    }

    private function addMember(Team $team, User $user, bool $captain = false): void
    {
        $member = new TeamMember(['team_id' => $team->id, 'user_id' => $user->id, 'joined_at' => now()]);
        $member->forceFill(['is_captain' => $captain]);

        try {
            $member->save();
        } catch (UniqueConstraintViolationException) {
            $this->ensureWithoutTeam($user);
            $this->fail('team', 'member_gone');
        }
    }

    private function cancelPendingApplications(User $user): void
    {
        $pending = $user->teamApplications()->where('status', TeamApplicationStatus::Pending)->with('team')->get();

        foreach ($pending as $application) {
            $application->forceFill(['status' => TeamApplicationStatus::Cancelled, 'reviewed_at' => now()])->save();
            $user->notify(new EcoNotification(__('ecocity.notify.application_cancelled', ['team' => $application->team->name])));
        }
    }

    public function ensureWithoutTeam(User $user): void
    {
        $current = $user->memberships()->whereNull('left_at')->with('team')->first();

        if ($current) {
            $this->fail('team', 'already_in_team', ['team' => $current->team->name]);
        }
    }

    /** Блокирует строку команды и проверяет, что она не расформирована. */
    public function lockTeam(Team $team): Team
    {
        $locked = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();

        if ($locked->disbanded_at) {
            $this->fail('team', 'team_disbanded', ['team' => $locked->name]);
        }

        return $locked;
    }

    private function lockUser(User $user): void
    {
        $fresh = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
        $user->setRawAttributes($fresh->getAttributes(), true);
    }

    private function ensureCaptain(Team $team, User $user): TeamMember
    {
        return $team->activeMembers()->where('user_id', $user->id)->where('is_captain', true)->first()
            ?? $this->fail('team', 'not_captain');
    }

    private function fail(string $field, string $message, array $replace = []): never
    {
        throw ValidationException::withMessages([$field => __("ecocity.$message", $replace)]);
    }
}
