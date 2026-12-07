<?php

namespace App\Observers;

use App\Models\Event;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Автоматически пишет в журнал создание, изменение и удаление ключевых моделей.
 * Массовые запросы через query builder сюда не попадают: их логируют сервисы явно.
 */
class AuditObserver
{
    private const IGNORED = [
        'created_at', 'updated_at', 'password', 'remember_token', 'token_hash', 'uses',
        'active_name', 'active_user_id', 'captain_team_id', 'active_team_id', 'pending_email',
    ];

    public function __construct(private AuditService $audit) {}

    public function created(Model $model): void
    {
        // при самостоятельной регистрации автор — сам новый пользователь
        $actor = auth()->user() ?? ($model instanceof User ? $model : null);
        $this->write($actor, 'created', $model, [], $this->visible($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $new = $this->visible($model->getChanges());

        // смену статуса мероприятия с причиной пишет EventStatusService
        if ($model instanceof Event) {
            $new = array_diff_key($new, array_flip(['status', 'cancel_reason', 'version']));
        }
        if (! $new) {
            return;
        }

        $old = [];
        foreach (array_keys($new) as $key) {
            $old[$key] = $model->getRawOriginal($key);
        }

        $this->write(auth()->user(), 'updated', $model, $old, $new);
    }

    public function deleted(Model $model): void
    {
        $this->write(auth()->user(), 'deleted', $model, $this->visible($model->getAttributes()), []);
    }

    private function write(?User $actor, string $verb, Model $model, array $old, array $new): void
    {
        $this->audit->log($actor, Str::snake(class_basename($model)).".$verb", $model, $old, $new);
    }

    private function visible(array $attributes): array
    {
        return array_diff_key($attributes, array_flip(self::IGNORED));
    }
}
