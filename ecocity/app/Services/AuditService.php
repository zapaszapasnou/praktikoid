<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Database\Eloquent\Model;

/** Журнал аудита (раздел 9.3). Запись идёт в транзакции вызывающего кода и откатывается вместе с ней. */
class AuditService
{
    public const TYPES = [
        User::class => 'Пользователь',
        Event::class => 'Мероприятие',
        EventRegistration::class => 'Регистрация на мероприятие',
        Team::class => 'Команда',
        TeamMember::class => 'Участник команды',
        TeamInvite::class => 'Приглашение',
        VolunteerApplication::class => 'Заявка волонтёра',
    ];

    public const ACTIONS = [
        'auth.login' => 'Вход',
        'auth.failed' => 'Неудачная попытка входа',
        'user.created' => 'Создан пользователь',
        'user.updated' => 'Изменён пользователь (в т. ч. блокировка)',
        'event.created' => 'Создано мероприятие',
        'event.updated' => 'Изменено мероприятие',
        'event.deleted' => 'Удалено мероприятие',
        'event.status' => 'Смена статуса мероприятия',
        'event_registration.created' => 'Регистрация команды',
        'event_registration.updated' => 'Изменение или отмена регистрации',
        'team.created' => 'Создана команда',
        'team.updated' => 'Изменена или расформирована команда',
        'team_member.created' => 'Вступление в команду',
        'team_member.updated' => 'Изменение состава или капитана',
        'team_invite.created' => 'Создано приглашение',
        'invite.revoked' => 'Отозвано приглашение',
        'volunteer_application.created' => 'Подана заявка волонтёра',
        'volunteer_application.updated' => 'Рассмотрена заявка волонтёра',
        'attendance.updated' => 'Отметка присутствия',
        'export.users' => 'Экспорт пользователей',
        'export.event_report' => 'Экспорт отчёта по мероприятию',
    ];

    private const SECRETS = ['password', 'password_confirmation', 'current_password', 'remember_token', 'token', 'token_hash', '_token', 'invite_link'];

    /** $actor = null — действие «Системы» или гостя. */
    public function log(?User $actor, string $action, ?Model $subject = null, array $old = [], array $new = []): void
    {
        AuditLog::create([
            'user_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'details' => [
                'old' => $this->clean($old),
                'new' => $this->clean($new),
                'ip' => app()->runningInConsole() && ! app()->runningUnitTests() ? null : request()->ip(),
            ],
            'created_at' => now(),
        ]);
    }

    private function clean(array $values): array
    {
        $values = array_diff_key($values, array_flip(self::SECRETS));

        return array_map(fn ($v) => is_array($v) ? $this->clean($v) : $v, $values);
    }
}
