<?php

namespace App\Services;

use App\Enums\TeamApplicationStatus;
use App\Models\Team;
use App\Models\TeamApplication;
use App\Models\User;
use App\Notifications\EcoNotification;
use App\Support\Dates;
use App\Support\Tx;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class TeamApplicationService
{
    public function __construct(private TeamMembershipService $membership) {}

    public function submit(Team $team, User $user): void
    {
        Tx::run(function () use ($team, $user) {
            // пользователь → команда: чтобы он не вступил в другую команду параллельно с подачей
            User::whereKey($user->id)->lockForUpdate()->first();
            $team = $this->membership->lockTeam($team);
            $this->membership->ensureWithoutTeam($user);

            if ($reason = $this->blocker($team, $user)) {
                throw ValidationException::withMessages(['team' => $reason]);
            }

            try {
                TeamApplication::create(['team_id' => $team->id, 'user_id' => $user->id]);
            } catch (UniqueConstraintViolationException) {
                $this->fail('application_pending');
            }

            $team->captainMembership?->user->notify(new EcoNotification(
                __('ecocity.notify.application_new', ['team' => $team->name, 'name' => $user->name]), "/teams/{$team->id}"
            ));
        });
    }

    /** Почему пользователь без команды сейчас не может подать заявку (null — может). */
    public function blocker(Team $team, User $user): ?string
    {
        $max = config('ecocity.max_team_size');
        if ($team->activeMembers()->count() >= $max) {
            return __('ecocity.team_full', ['team' => $team->name, 'max' => $max]);
        }

        if ($team->applications()->where('user_id', $user->id)->where('status', TeamApplicationStatus::Pending)->exists()) {
            return __('ecocity.application_pending');
        }

        $rejected = $team->applications()->where('user_id', $user->id)
            ->where('status', TeamApplicationStatus::Rejected)->latest('reviewed_at')->first();
        $until = $rejected?->reviewed_at?->copy()->addHours(config('ecocity.reapply_cooldown_hours'));

        return $until?->isFuture()
            ? __('ecocity.reapply', ['team' => $team->name, 'datetime' => Dates::format($until)])
            : null;
    }

    public function withdraw(TeamApplication $application): void
    {
        Tx::run(function () use ($application) {
            $this->lockPending($application)->forceFill(['status' => TeamApplicationStatus::Withdrawn])->save();
        });
    }

    public function approve(TeamApplication $application): void
    {
        Tx::run(function () use ($application) {
            $user = $application->user;
            $team = $application->team;

            // порядок блокировок: пользователь → команда → заявка
            User::whereKey($user->id)->lockForUpdate()->first();
            $team = $this->membership->lockTeam($team);
            $locked = $this->lockPending($application);

            $locked->forceFill(['status' => TeamApplicationStatus::Approved, 'reviewed_at' => now()])->save();
            $this->membership->join($team, $user);

            $user->notify(new EcoNotification(__('ecocity.notify.application_approved', ['team' => $team->name]), "/teams/{$team->id}"));
        });
    }

    public function reject(TeamApplication $application, ?string $comment): void
    {
        Tx::run(function () use ($application, $comment) {
            $this->lockPending($application)->forceFill(['status' => TeamApplicationStatus::Rejected, 'reviewed_at' => now()])->save();

            $message = __('ecocity.notify.application_rejected', ['team' => $application->team->name]);
            if ($comment) {
                $message .= ' '.__('ecocity.notify.comment', ['comment' => $comment]);
            }
            $application->user->notify(new EcoNotification($message, "/teams/{$application->team_id}"));
        });
    }

    private function lockPending(TeamApplication $application): TeamApplication
    {
        $locked = TeamApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();

        if ($locked->status !== TeamApplicationStatus::Pending) {
            $this->fail('application_closed');
        }

        return $locked;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['team' => __("ecocity.$message")]);
    }
}
