<?php

namespace Tests;

use App\Enums\EventStatus;
use App\Models\Direction;
use App\Models\Event;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/** Общие помощники. Тесты работают на демонстрационных данных сидера (Приложение А). */
abstract class TestCase extends BaseTestCase
{
    protected $seed = true;

    protected function admin(): User
    {
        return User::where('email', 'admin@ecocity.wsk')->firstOrFail();
    }

    protected function user(int $n): User
    {
        return User::where('email', sprintf('user%02d@ecocity.wsk', $n))->firstOrFail();
    }

    protected function team(string $name): Team
    {
        return Team::where('name', $name)->firstOrFail();
    }

    /** Мероприятие с открытой регистрацией, не пересекающееся с демонстрационными. */
    protected function makeEvent(array $attributes = []): Event
    {
        $event = new Event;
        $event->forceFill($attributes + [
            'direction_id' => Direction::value('id'),
            'title' => 'Тестовый субботник',
            'description' => str_repeat('Описание мероприятия. ', 5),
            'location' => 'Астана',
            'status' => EventStatus::RegistrationOpen,
            'starts_at' => now()->addDays(40),
            'ends_at' => now()->addDays(40)->addHours(3),
            'registration_starts_at' => now()->subDay(),
            'registration_ends_at' => now()->addDays(30),
            'max_participants' => 20,
            'version' => 1,
        ])->save();

        return $event;
    }
}
