<?php

namespace App\Support;

use Closure;
use Illuminate\Database\DetectsConcurrencyErrors;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Транзакция для операций с блокировками (SELECT ... FOR UPDATE).
 *
 * Уровень READ COMMITTED нужен, чтобы после ожидания блокировки обычные SELECT
 * видели уже зафиксированные чужие изменения, а не старый снимок REPEATABLE READ.
 * Порядок блокировок во всём приложении: пользователь → команда → мероприятия (по id).
 */
class Tx
{
    use DetectsConcurrencyErrors;

    private const ATTEMPTS = 3;

    public static function run(Closure $callback): mixed
    {
        // вложенный вызов (или тесты с RefreshDatabase): уровень уже не поменять
        if (DB::transactionLevel() > 0) {
            return DB::transaction($callback);
        }

        for ($attempt = 1; ; $attempt++) {
            DB::statement('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');

            try {
                return DB::transaction($callback);
            } catch (Throwable $e) {
                if ($attempt >= self::ATTEMPTS || ! (new self)->causedByConcurrencyError($e)) {
                    throw $e;
                }
            }
        }
    }
}
