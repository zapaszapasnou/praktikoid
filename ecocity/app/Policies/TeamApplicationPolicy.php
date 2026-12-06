<?php

namespace App\Policies;

use App\Models\TeamApplication;
use App\Models\User;

class TeamApplicationPolicy
{
    public function withdraw(User $actor, TeamApplication $application): bool
    {
        return $application->user_id === $actor->id;
    }

    public function review(User $actor, TeamApplication $application): bool
    {
        return (new TeamPolicy)->manage($actor, $application->team);
    }
}
