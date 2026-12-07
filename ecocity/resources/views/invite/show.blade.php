<x-layout :title="'Приглашение в команду «'.$team->name.'»'" description="Приглашение вступить в волонтёрскую команду EcoCity.">
    <div class="card narrow">
        <h1>Приглашение в команду «{{ $team->name }}»</h1>
        <x-errors />
        @if ($team->description)<p class="pre">{{ $team->description }}</p>@endif
        <p>Капитан: {{ $team->captainMembership?->user->name ?? '—' }}<br>Участников: {{ $team->active_members_count }} из {{ config('ecocity.max_team_size') }}</p>

        @guest
            <p>Чтобы вступить, войдите или зарегистрируйтесь — после этого вы вернётесь на эту страницу.</p>
            <div class="actions"><a class="btn" href="/login">Войти</a> <a class="btn secondary" href="/register">Зарегистрироваться</a></div>
        @else
            @if ($current)
                <p>{{ __('ecocity.already_in_team', ['team' => $current->team->name]) }}</p>
                <p><a href="/teams/{{ $current->team_id }}">Моя команда</a></p>
            @else
                <form method="POST" action="/invite/{{ $token }}">
                    @csrf
                    <button class="btn">Вступить в команду</button>
                </form>
            @endif
        @endguest
    </div>
</x-layout>
