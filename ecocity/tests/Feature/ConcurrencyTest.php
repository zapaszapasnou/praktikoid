<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/** Сценарий 14. Данные должны быть зафиксированы, поэтому без транзакции RefreshDatabase. */
class ConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    protected function tearDown(): void
    {
        // после этого теста таблицы откатываются: следующие должны мигрировать заново
        $this->beforeApplicationDestroyed(fn () => RefreshDatabaseState::$migrated = false);
        parent::tearDown();
    }

    public function test_parallel_registrations_never_exceed_limit(): void
    {
        $event = $this->makeEvent(['max_participants' => 10]);
        $captains = [];

        foreach (range(1, 10) as $n) {
            $team = Team::create(['name' => "Параллельная $n"]);
            foreach ([1, 2] as $k) {
                $user = User::create(['name' => "Участник $n $k", 'email' => "p$n-$k@example.com", 'phone' => sprintf('+7705%05d%02d', $n, $k), 'password' => 'secret123']);
                $team->memberships()->make(['user_id' => $user->id, 'joined_at' => now()])->forceFill(['is_captain' => $k === 1])->save();
                if ($k === 1) {
                    $captains[] = $user->id;
                }
            }
        }

        $env = ['APP_ENV' => 'testing', 'DB_DATABASE' => config('database.connections.mysql.database'), 'CACHE_STORE' => 'array'];
        $processes = array_map(fn ($id) => new Process([PHP_BINARY, 'tests/register_process.php', (string) $id, (string) $event->id], base_path(), $env), $captains);

        array_walk($processes, fn (Process $p) => $p->start());
        foreach ($processes as $process) {
            $process->wait();
            $this->assertSame(0, $process->getExitCode(), $process->getOutput().$process->getErrorOutput());
        }

        $this->assertSame(10, $event->occupiedSeats());
    }
}
