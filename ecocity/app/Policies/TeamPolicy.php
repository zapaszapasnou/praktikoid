<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TeamPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, Team $team): Response
    {
        return ! $team->disbanded_at || $actor->role === UserRole::Admin
            ? Response::allow() : Response::denyAsNotFound();
    }

    /** Состав в команде проверяет сервис, чтобы показать понятное сообщение. */
    public function create(User $actor): bool
    {
        return $actor->role === UserRole::User;
    }

    /** Подача заявки и вступление по приглашению. */
    public function join(User $actor): bool
    {
        return $actor->role === UserRole::User;
    }

    /** Всё управление командой: описание, заявки, приглашения, состав, капитанство. */
    public function manage(User $actor, Team $team): bool
    {
        return ! $team->disbanded_at
            && $team->activeMembers()->where('user_id', $actor->id)->where('is_captain', true)->exists();
    }

    public function leave(User $actor, Team $team): bool
    {
        return $team->activeMembers()->where('user_id', $actor->id)->exists();
    }

    public function viewHistory(User $actor, Team $team): bool
    {
        return $actor->role === UserRole::Admin;
    }
}
