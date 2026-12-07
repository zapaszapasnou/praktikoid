<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\EventRegistration;
use App\Models\User;

class EventRegistrationPolicy
{
    /** Только капитан команды, которой принадлежит регистрация. */
    public function cancel(User $actor, EventRegistration $registration): bool
    {
        return (new TeamPolicy)->manage($actor, $registration->team);
    }

    public function exclude(User $actor, EventRegistration $registration): bool
    {
        return $actor->role === UserRole::Admin;
    }
}
