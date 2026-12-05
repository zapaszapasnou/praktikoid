<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    private Carbon $d;

    public function run(): void
    {
        $this->d = now();
        DB::transaction(function () {
            $u = $this->users();
            $t = $this->teams($u);
            $dir = [];
            foreach (['парки и скверы', 'водоёмы', 'улицы', 'озеленение'] as $name) {
                $dir[$name] = $this->add('directions', ['name' => $name], false);
            }
            $this->events($u, $t, $dir);
            $this->other($u, $t, $dir);
        });
    }

    private function add(string $table, array $row, bool $stamps = true): int
    {
        if ($stamps) {
            $row += ['created_at' => $this->d, 'updated_at' => $this->d];
        }

        return DB::table($table)->insertGetId($row);
    }

    /** D+$days в $time по Asia/Almaty, результат в UTC. */
    private function at(int $days, string $time): Carbon
    {
        return $this->d->copy()->setTimezone(config('ecocity.display_timezone'))
            ->addDays($days)->setTimeFromTimeString($time)->utc();
    }

    private function users(): array
    {
        $u = [];
        foreach ([['admin', 'Администратор EcoCity', 'adminpass'], ['admin2', 'Второй администратор', 'adminpass2']] as $i => [$key, $name, $pass]) {
            $u[$key] = $this->add('users', ['name' => $name, 'email' => "$key@ecocity.wsk", 'phone' => '+7700000000'.($i + 1), 'password' => Hash::make($pass), 'role' => 'admin']);
        }
        $names = explode(',', 'Айдар Сапаров,Алия Нурланова,Данияр Ахметов,Мадина Касымова,Ерлан Жумабеков,Анна Ким,Тимур Оспанов,Дина Сеитова,Руслан Исаев,Жанна Абенова,Арман Тулегенов,Ольга Петрова,Нурсултан Беков,Камила Ержанова,Максим Волков,Асель Муканова,Илья Смирнов,Гульнара Садыкова,Санжар Омаров,Инкар Байжанова,Артём Ли,Салтанат Кенжеева,Бауыржан Алиев,Мария Иванова,Олжас Рахимов,Томирис Есенова,Дмитрий Орлов,Айгерим Султанова,Ермек Досанов,Виктор Павлов');
        $password = Hash::make('userpass1');
        foreach ($names as $i => $name) {
            $n = $i + 1;
            $u[$n] = $this->add('users', [
                'name' => $name, 'email' => sprintf('user%02d@ecocity.wsk', $n), 'phone' => sprintf('+7701%07d', 1000000 + $n),
                'password' => $password, 'is_blocked' => $n === 30, 'blocked_reason' => $n === 30 ? 'Нарушение правил сообщества' : null,
            ]);
        }

        return $u;
    }

    private function teams(array $u): array
    {
        $t = [];
        $list = [
            'Зелёный патруль' => range(1, 5), 'Чистый берег' => range(6, 12), 'Эко-десант' => range(13, 20),
            'Листопад' => range(21, 23), 'Городские садовники' => range(24, 25), 'Одиночка' => [26],
        ];
        foreach ($list as $name => $members) {
            $t[$name] = $this->add('teams', ['name' => $name]);
            foreach ($members as $i => $n) {
                $this->add('team_members', [
                    'team_id' => $t[$name], 'user_id' => $u[$n], 'is_captain' => $i === 0,
                    'joined_at' => $this->d->copy()->subDays($n === 5 ? 10 : 40),
                ], false);
            }
        }
        $old = $this->add('teams', ['name' => 'Старая гвардия', 'disbanded_at' => $this->d->copy()->subDays(30)]);
        $this->add('team_members', ['team_id' => $old, 'user_id' => $u[27], 'joined_at' => $this->d->copy()->subDays(60), 'left_at' => $this->d->copy()->subDays(30), 'leave_reason' => 'disbanded'], false);

        return $t;
    }

    private function events(array $u, array $t, array $dir): void
    {
        $patrol = ['Зелёный патруль', range(1, 5), 'confirmed'];
        $landing = ['Эко-десант', range(13, 20), 'confirmed'];
        // название, направление, статус, день, начало, конец, рег. с, рег. по, лимит, регистрации
        $events = [
            ['Субботник в Центральном парке', 'парки и скверы', 'registration_open', 7, '10:00', '14:00', -5, 5, 20, [$patrol, ['Чистый берег', range(6, 12), 'confirmed']]],
            ['Очистка берега реки Есиль', 'водоёмы', 'registration_open', 7, '13:00', '17:00', -5, 6, 15, [$landing]],
            ['Чистые улицы Старого города', 'улицы', 'registration_open', 12, '09:00', '12:00', -3, 10, 10, [$landing, ['Зелёный патруль', range(1, 5), 'waitlist']]],
            ['Высадка деревьев в сквере Победы', 'озеленение', 'registration_closed', 2, '10:00', '15:00', -10, -1, 30, [['Листопад', range(21, 23), 'confirmed'], ['Городские садовники', [24, 25], 'confirmed']]],
            ['Весенняя уборка набережной', 'водоёмы', 'completed', -20, '10:00', '13:00', -35, -22, 25, [['Зелёный патруль', range(1, 4), 'confirmed'], $landing]],
            ['Эко-марафон', 'улицы', 'cancelled', 15, '08:00', '12:00', -10, 10, 50, [['Чистый берег', range(6, 12), 'cancelled']]],
            ['Озеленение школьного двора', 'озеленение', 'draft', 30, '10:00', '13:00', 5, 25, 20, []],
            ['Уборка лесопарка', 'парки и скверы', 'registration_open', 25, '10:00', '14:00', 2, 20, 40, []],
        ];
        $chains = [
            3 => ['draft', 'registration_open', 'registration_closed'],
            4 => ['draft', 'registration_open', 'registration_closed', 'completed'],
            5 => ['draft', 'registration_open', 'cancelled'],
        ];
        $reason = 'Неблагоприятный прогноз погоды: штормовое предупреждение';
        foreach ($events as $i => [$title, $d, $status, $day, $from, $to, $regFrom, $regTo, $limit, $regs]) {
            $id = $this->add('events', [
                'direction_id' => $dir[$d], 'title' => $title, 'description' => "$title. Присоединяйтесь всей командой: инвентарь и перчатки выдаются на месте.",
                'location' => "Астана, $title", 'status' => $status, 'max_participants' => $limit,
                'starts_at' => $this->at($day, $from), 'ends_at' => $this->at($day, $to),
                'registration_starts_at' => $this->at($regFrom, '00:00'), 'registration_ends_at' => $this->at($regTo, '23:59'),
                'cancel_reason' => $status === 'cancelled' ? $reason : null,
            ]);
            foreach ($regs as [$team, $members, $regStatus]) {
                $reg = $this->add('event_registrations', [
                    'event_id' => $id, 'team_id' => $t[$team], 'status' => $regStatus,
                    'cancel_reason' => $regStatus === 'cancelled' ? 'Отменена в связи с отменой мероприятия' : null,
                ]);
                foreach ($members as $n) {
                    $this->add('event_registration_members', ['event_registration_id' => $reg, 'user_id' => $u[$n], 'attended' => $status === 'completed' ? ! in_array($n, [19, 20]) : null], false);
                }
            }
            $prev = null;
            foreach ($chains[$i] ?? [] as $step => $next) {
                $this->add('event_status_histories', [
                    'event_id' => $id, 'user_id' => $u['admin'], 'from_status' => $prev, 'to_status' => $next,
                    'reason' => $next === 'cancelled' ? $reason : null, 'created_at' => $this->d->copy()->subDays(40)->addDays($step),
                ], false);
                $prev = $next;
            }
        }
    }

    private function other(array $u, array $t, array $dir): void
    {
        foreach ([[27, 'Листопад', 'pending'], [28, 'Зелёный патруль', 'pending'], [28, 'Эко-десант', 'pending'], [29, 'Чистый берег', 'rejected']] as [$n, $team, $status]) {
            $this->add('team_applications', ['team_id' => $t[$team], 'user_id' => $u[$n], 'status' => $status, 'reviewed_at' => $status === 'rejected' ? $this->d->copy()->subHours(2) : null]);
        }
        foreach (['1' => $this->d->copy()->addHours(config('ecocity.invite_ttl_hours')), '2' => $this->d->copy()->subHour()] as $k => $expires) {
            $this->add('team_invites', ['team_id' => $t['Чистый берег'], 'created_by' => $u[6], 'token_hash' => hash('sha256', 'TESTINVITE000000000000000000000000000000'.$k), 'max_uses' => config('ecocity.invite_max_uses'), 'expires_at' => $expires]);
        }
        $user29 = DB::table('users')->find($u[29]);
        foreach ([
            ['Алексей Морозов', 'morozov@example.com', 'individual', null, 'pending'],
            ['Аружан Темирова', 'temirova@example.com', 'team', 'Листопад', 'pending'],
            ['Сергей Новиков', 'novikov@example.com', 'team', 'Новые лица', 'pending'],
            [$user29->name, $user29->email, 'individual', null, 'approved'],
            ['Павел Зайцев', 'zaitsev@example.com', 'individual', null, 'rejected'],
        ] as $i => [$name, $email, $format, $team, $status]) {
            $done = $status !== 'pending';
            $this->add('volunteer_applications', [
                'name' => $name, 'email' => $email, 'phone' => $status === 'approved' ? $user29->phone : '+7702000000'.$i,
                'format' => $format, 'team_name' => $team, 'direction_id' => $dir['водоёмы'], 'availability' => json_encode(['weekends']),
                'status' => $status, 'reject_reason' => $status === 'rejected' ? 'Указаны неполные контактные данные' : null,
                'user_id' => $status === 'approved' ? $user29->id : null,
                'reviewed_by' => $done ? $u['admin'] : null, 'reviewed_at' => $done ? $this->d : null,
            ]);
        }
        foreach ([null, null, $this->d] as $read) {
            DB::table('notifications')->insert(['id' => (string) Str::uuid(), 'type' => 'demo', 'notifiable_type' => 'App\\Models\\User', 'notifiable_id' => $u[1], 'data' => json_encode(['message' => 'Уведомление команды «Зелёный патруль»'], JSON_UNESCAPED_UNICODE), 'read_at' => $read, 'created_at' => $this->d, 'updated_at' => $this->d]);
        }
    }
}
