<?php

namespace App\Enums;

/** Значения столбца team_members.leave_reason. */
enum LeaveReason: string
{
    case Left = 'left';
    case RemovedByCaptain = 'removed_by_captain';
    case RemovedByAdmin = 'removed_by_admin';
    case Blocked = 'blocked';
    case Disbanded = 'disbanded';

    public function label(): string
    {
        return match ($this) {
            self::Left => 'Вышел сам',
            self::RemovedByCaptain => 'Исключён капитаном',
            self::RemovedByAdmin => 'Исключён администратором',
            self::Blocked => 'Заблокирован',
            self::Disbanded => 'Команда расформирована',
        };
    }
}
