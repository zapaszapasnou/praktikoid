<?php

namespace App\Policies;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class EventPolicy
{
    public function viewAny(?User $actor): bool
    {
        return true;
    }

    /** Черновик для всех, кроме администратора, не существует. */
    public function view(?User $actor, Event $event): Response
    {
        return $event->status !== EventStatus::Draft || $actor?->role === UserRole::Admin
            ? Response::allow() : Response::denyAsNotFound();
    }

    public function create(User $actor): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function update(User $actor, Event $event): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function delete(User $actor, Event $event): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function changeStatus(User $actor, Event $event): bool
    {
        return $actor->role === UserRole::Admin;
    }

    /** Команда определяется на сервере по капитанству, из запроса её id не берётся. */
    public function register(User $actor, Event $event): bool
    {
        return $actor->memberships()->whereNull('left_at')->where('is_captain', true)->exists();
    }

    public function markAttendance(User $actor, Event $event): bool
    {
        return $actor->role === UserRole::Admin;
    }
}
