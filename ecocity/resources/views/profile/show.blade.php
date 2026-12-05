<x-layout title="Профиль">
    <h1>Профиль</h1>
    @php($tz = config('ecocity.display_timezone'))
    <div class="card">
        <p>{{ $user->name }}<br>{{ \App\Support\Phone::format($user->phone) }}<br>{{ $user->email }}</p>
        <p>Дата регистрации: {{ $user->created_at->timezone($tz)->format(config('ecocity.datetime_format')) }}</p>
        <p>Команда:
            @if ($membership) {{ $membership->team->name }} @if ($membership->is_captain) (Капитан) @endif
            @else не состоите @endif
        </p>
        @if ($volunteer)
            <p>Предпочтения: {{ $volunteer->direction->name }};
                {{ collect($volunteer->availability)->map(fn ($v) => ['weekday_morning' => 'будние дни утром', 'weekday_evening' => 'будние дни вечером', 'weekends' => 'выходные дни'][$v] ?? $v)->implode(', ') }}</p>
        @endif
        <p><a href="/profile/password">Сменить пароль</a></p>
    </div>
    <div class="card">
        <h2>Мои мероприятия</h2>
        @foreach (['Предстоящие' => $upcoming, 'История участия' => $history] as $heading => $rows)
            <h3>{{ $heading }}</h3>
            <ul>
                @forelse ($rows as $row)
                    <li>{{ $row->registration->event->title }} — {{ $row->registration->event->starts_at->timezone($tz)->format(config('ecocity.datetime_format')) }}, команда «{{ $row->registration->team->name }}»
                        @if ($heading === 'История участия') — {{ $row->attended ? 'Присутствовал' : 'Отсутствовал' }} @endif</li>
                @empty
                    <li>Пока нет.</li>
                @endforelse
            </ul>
        @endforeach
    </div>
    <div class="card narrow">
        <h2>Редактирование</h2>
        <form method="POST" action="/profile">
            @csrf @method('PUT')
            <x-field name="name" label="Имя" :value="$user->name" />
            <x-field name="email" label="Электронная почта" type="email" :value="$user->email" />
            <x-field name="phone" label="Телефон" type="tel" :value="\App\Support\Phone::format($user->phone)" />
            <button class="btn" type="submit">Сохранить</button>
        </form>
    </div>
</x-layout>
