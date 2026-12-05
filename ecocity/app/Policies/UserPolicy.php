<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function update(User $actor, User $user): bool
    {
        return $actor->is($user);
    }

    public function viewAny(User $actor): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function block(User $actor, User $user): bool
    {
        return $actor->role === UserRole::Admin && $user->role !== UserRole::Admin;
    }
}
