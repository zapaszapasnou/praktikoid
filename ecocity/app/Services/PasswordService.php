<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PasswordService
{
    public function change(User $user, string $password, string $currentSessionId): void
    {
        $user->forceFill(['password' => $password, 'must_change_password' => false, 'remember_token' => Str::random(60)])->save();

        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $currentSessionId)->delete();
    }
}
