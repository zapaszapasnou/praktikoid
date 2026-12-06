<x-layout title="Пользователи">
    <h1>Пользователи</h1>
    @if ($errors->any())<p class="error" role="alert">{{ $errors->first() }}</p>@endif
    <form class="card filters" method="GET" action="/users">
        <label>Поиск <input name="q" value="{{ request('q') }}"></label>
        @foreach ([
            'team' => ['Команда', ['' => 'Все', 'with' => 'В команде', 'without' => 'Без команды']],
            'state' => ['Статус', ['' => 'Все', 'active' => 'Активен', 'blocked' => 'Заблокирован']],
            'sort' => ['Сортировать', ['created_at' => 'По дате регистрации', 'name' => 'По имени']],
            'dir' => ['Порядок', ['desc' => 'По убыванию', 'asc' => 'По возрастанию']],
        ] as $name => [$label, $options])
            <label>{{ $label }}
                <select name="{{ $name }}">
                    @foreach ($options as $value => $text)<option value="{{ $value }}" @selected(request($name) === $value)>{{ $text }}</option>@endforeach
                </select>
            </label>
        @endforeach
        <button class="btn">Применить</button>
        <a href="{{ url('/users/export.csv').'?'.http_build_query(request()->except('page')) }}">Экспорт CSV</a>
    </form>
    <div class="table">
        <table>
            <thead><tr><th>Имя</th><th>Телефон</th><th>Email</th><th>Команда</th><th>Статус</th><th>Регистрация</th><th>Действие</th></tr></thead>
            <tbody>
                @forelse ($users as $user)
                    @php($m = $user->memberships->first())
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ \App\Support\Phone::format($user->phone) }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $m?->team->name ?? '—' }} {{ $m?->is_captain ? '(Капитан)' : '' }}</td>
                        <td>{{ $user->is_blocked ? 'Заблокирован: '.$user->blocked_reason : 'Активен' }}</td>
                        <td>{{ $user->created_at->timezone(config('ecocity.display_timezone'))->format(config('ecocity.datetime_format')) }}</td>
                        <td>
                            @can('block', $user)
                                <form method="POST" action="/users/{{ $user->id }}/block">
                                    @csrf
                                    @if ($user->is_blocked)
                                        @method('DELETE')
                                        <button class="btn">Разблокировать</button>
                                    @else
                                        <input name="reason" required maxlength="255" aria-label="Причина блокировки: {{ $user->name }}" placeholder="Причина">
                                        <button class="btn">Заблокировать</button>
                                    @endif
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Никого не найдено.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links('components.pagination') }}
</x-layout>
