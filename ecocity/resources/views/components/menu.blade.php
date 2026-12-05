@php
    $user = auth()->user();
    $links = [['/', 'Главная'], ['/about', 'О компании'], ['/events', 'Мероприятия']];
    if (! $user) {
        array_push($links, ['/volunteer', 'Как стать волонтёром'], ['/login', 'Вход'], ['/register', 'Регистрация']);
    } else {
        $links[] = ['/teams', 'Команды'];
        if ($user->role === \App\Enums\UserRole::Admin) {
            $pending = \App\Models\VolunteerApplication::where('status', 'pending')->count();
            array_push($links, ['/users', 'Пользователи'], ['/applications', "Заявки волонтёров ($pending)"], ['/reports', 'Отчёты'], ['/audit', 'Журнал']);
        } elseif ($teamId = $user->memberships()->whereNull('left_at')->value('team_id')) {
            $links[] = ["/teams/$teamId", 'Моя команда'];
        }
        array_push($links, ['/notifications', 'Уведомления ('.$user->unreadNotifications()->count().')'], ['/profile', 'Профиль']);
    }
    // из совпавших ссылок активна самая длинная (например, «Моя команда», а не «Команды»)
    $active = collect($links)->pluck(0)
        ->filter(fn ($href) => $href === '/' ? request()->is('/') : request()->is(ltrim($href, '/'), ltrim($href, '/').'/*'))
        ->sortByDesc(fn ($href) => strlen($href))->first();
@endphp
<ul>
    @foreach ($links as [$href, $label])
        <li><a href="{{ $href }}" @if ($href === $active) aria-current="page" @endif>{{ $label }}</a></li>
    @endforeach
    @auth
        <li><form method="POST" action="/logout">@csrf<button type="submit">Выход</button></form></li>
    @endauth
</ul>
