<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Запуск: php artisan db:seed --class=LoadTestSeeder (один раз на базу). */
class LoadTestSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $now = now();
            $stamps = ['created_at' => $now, 'updated_at' => $now];
            $password = Hash::make('userpass1');

            DB::table('directions')->insertOrIgnore(['name' => 'парки и скверы']);
            $directions = DB::table('directions')->pluck('id');

            $users = [];
            for ($i = 1; $i <= 2000; $i++) {
                $users[] = DB::table('users')->insertGetId(['name' => "Участник $i", 'email' => "load$i@load.test", 'phone' => sprintf('+7705%07d', $i), 'password' => $password] + $stamps);
            }

            $teams = [];
            foreach (array_chunk(array_slice($users, 0, 1800), 6) as $i => $members) {
                $team = DB::table('teams')->insertGetId(['name' => 'Нагрузочная команда '.($i + 1)] + $stamps);
                $teams[$team] = $members;
                DB::table('team_members')->insert(array_map(fn ($user, $n) => ['team_id' => $team, 'user_id' => $user, 'is_captain' => $n === 0, 'joined_at' => $now->copy()->subDays(200)], $members, array_keys($members)));
            }

            $ids = array_keys($teams);
            for ($i = 0; $i < 200; $i++) {
                $start = $now->copy()->addDays($i - 100);
                $done = $start->isPast();
                $event = DB::table('events')->insertGetId([
                    'direction_id' => $directions[$i % $directions->count()], 'title' => 'Нагрузочное мероприятие '.($i + 1),
                    'description' => 'Данные для проверки производительности.', 'location' => 'Астана',
                    'status' => $done ? 'completed' : 'registration_open', 'max_participants' => 30,
                    'starts_at' => $start, 'ends_at' => $start->copy()->addHours(3),
                    'registration_starts_at' => $start->copy()->subDays(120), 'registration_ends_at' => $start->copy()->subDay(),
                ] + $stamps);
                for ($k = 0; $k < 3; $k++) {
                    $team = $ids[($i * 3 + $k) % count($ids)];
                    $registration = DB::table('event_registrations')->insertGetId(['event_id' => $event, 'team_id' => $team, 'status' => 'confirmed'] + $stamps);
                    DB::table('event_registration_members')->insert(array_map(fn ($user) => ['event_registration_id' => $registration, 'user_id' => $user, 'attended' => $done ? true : null], $teams[$team]));
                }
            }
        });
    }
}
