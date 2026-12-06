<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\VolunteerApplication;

class VolunteerApplicationPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function review(User $actor, VolunteerApplication $application): bool
    {
        return $actor->role === UserRole::Admin;
    }
}
