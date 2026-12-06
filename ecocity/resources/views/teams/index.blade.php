<x-layout title="Команды" description="Волонтёрские команды EcoCity: состав, капитаны и участие в мероприятиях.">
    <h1>Команды</h1>
    <x-errors />
    @if (! $isAdmin && ! $hasTeam)<p><a class="btn" href="/teams/new">Создать команду</a></p>@endif

    <form class="card filters" method="GET" action="/teams">
        <label>Название <input name="q" value="{{ request('q') }}" maxlength="100"></label>
        <label>Сортировать
            <select name="sort">
                <option value="name">По названию</option>
                <option value="members" @selected(request('sort') === 'members')>По числу участников</option>
            </select>
        </label>
        <label>Порядок
            <select name="dir">
                <option value="asc">По возрастанию</option>
                <option value="desc" @selected(request('dir') === 'desc')>По убыванию</option>
            </select>
        </label>
        <label><input type="checkbox" name="free" value="1" @checked(request()->boolean('free'))>Есть свободные места</label>
        @if ($isAdmin)
            <label><input type="checkbox" name="disbanded" value="1" @checked(request()->boolean('disbanded'))>Показывать расформированные</label>
        @endif
        <button class="btn">Применить</button>
    </form>

    <div class="grid">
        @forelse ($teams as $team)
            <article class="card">
                <h2><a href="/teams/{{ $team->id }}">{{ $team->name }}</a></h2>
                @if ($team->disbanded_at)<p><span class="badge">Расформирована</span></p>@endif
                <p>Капитан: {{ $team->captainMembership?->user->name ?? '—' }}<br>
                    Участников: {{ $team->members_count }} из {{ config('ecocity.max_team_size') }}<br>
                    Мероприятий с подтверждённой регистрацией: {{ $team->confirmed_count }}</p>
            </article>
        @empty
            <p class="card">Команд не найдено.</p>
        @endforelse
    </div>

    {{ $teams->links('components.pagination') }}
</x-layout>
