<?php

namespace App\Services;

use App\Enums\VolunteerApplicationStatus;
use App\Mail\VolunteerApproved;
use App\Mail\VolunteerRejected;
use App\Models\Team;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Support\Tx;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class VolunteerReviewService
{
    public function __construct(private TeamApplicationService $teamApplications) {}

    /** @return list<string> предупреждения для администратора */
    public function approve(VolunteerApplication $application, User $admin): array
    {
        $password = Str::password(12, symbols: false);

        [$user, $warnings] = Tx::run(function () use ($application, $admin, $password) {
            $application = $this->lockPending($application);

            if (User::where('email', Str::lower($application->email))->exists()) {
                $this->fail('email_taken');
            }
            if (User::where('phone', $application->phone)->exists()) {
                $this->fail('phone_taken');
            }

            try {
                $user = new User([
                    'name' => $application->name,
                    'email' => Str::lower($application->email),
                    'phone' => $application->phone,
                    'password' => $password,
                ]);
                $user->forceFill(['must_change_password' => true])->save();
            } catch (UniqueConstraintViolationException) {
                $this->fail('email_taken');
            }
            $user->refresh();

            $this->review($application, $admin, VolunteerApplicationStatus::Approved, ['user_id' => $user->id]);

            return [$user, $this->requestTeam($application, $user)];
        });

        // письмо — только после фиксации транзакции
        if (! $this->send($user->email, new VolunteerApproved($user->name, $user->email, $password))) {
            $warnings[] = __('ecocity.mail_failed', ['email' => $user->email]);
        }

        return $warnings;
    }

    /** @return list<string> */
    public function reject(VolunteerApplication $application, User $admin, string $reason): array
    {
        $application = Tx::run(function () use ($application, $admin, $reason) {
            $locked = $this->lockPending($application);
            $this->review($locked, $admin, VolunteerApplicationStatus::Rejected, ['reject_reason' => $reason]);

            return $locked;
        });

        return $this->send($application->email, new VolunteerRejected($application->name, $reason))
            ? [] : [__('ecocity.mail_failed', ['email' => $application->email])];
    }

    /** Автоматическая заявка в указанную волонтёром команду. */
    private function requestTeam(VolunteerApplication $application, User $user): array
    {
        if ($application->format !== 'team' || blank($application->team_name)) {
            return [];
        }

        $team = Team::whereNull('disbanded_at')->where('active_name', Str::lower(Str::squish($application->team_name)))->first();

        if (! $team) {
            return [__('ecocity.volunteer_team_not_found', ['team' => $application->team_name])];
        }

        try {
            $this->teamApplications->submit($team, $user);
        } catch (ValidationException $e) {
            return [__('ecocity.volunteer_team_failed', ['reason' => $e->getMessage()])];
        }

        return [];
    }

    private function lockPending(VolunteerApplication $application): VolunteerApplication
    {
        $locked = VolunteerApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();

        if ($locked->status !== VolunteerApplicationStatus::Pending) {
            $this->fail('application_reviewed', ['id' => $locked->id]);
        }

        return $locked;
    }

    private function review(VolunteerApplication $application, User $admin, VolunteerApplicationStatus $status, array $extra): void
    {
        $application->forceFill($extra + ['status' => $status, 'reviewed_by' => $admin->id, 'reviewed_at' => now()])->save();
    }

    private function send(string $email, Mailable $mail): bool
    {
        try {
            Mail::to($email)->send($mail);

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    private function fail(string $message, array $replace = []): never
    {
        throw ValidationException::withMessages(['application' => __("ecocity.$message", $replace)]);
    }
}
