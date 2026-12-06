<?php

namespace App\Services;

use App\Models\User;
use App\Support\Tx;

class UserBlockService
{
    public function __construct(private TeamMembershipService $teams) {}

    public function block(User $user, string $reason): void
    {
        Tx::run(function () use ($user, $reason) {
            // блокируем строку, чтобы пользователь не успел вступить в команду параллельно
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $this->teams->removeForBlock($user);
            $user->forceFill(['is_blocked' => true, 'blocked_reason' => $reason])->save();
        });
    }

    public function unblock(User $user): void
    {
        $user->forceFill(['is_blocked' => false, 'blocked_reason' => null])->save();
    }
}
