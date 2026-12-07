<x-layout title="Отчёты">
    <h1>Отчёты</h1>
    <x-errors />
    <form class="card filters" method="GET" action="/reports">
        <label>С <input type="date" name="from" value="{{ $fromDay }}"></label>
        <label>По <input type="date" name="to" value="{{ $toDay }}"></label>
        <button class="btn">Показать</button>
    </form>

    <h2>Сводный отчёт по направлениям</h2>
    <div class="table">
        <table>
            <thead>
                <tr>
                    <th>Направление</th>
                    @foreach ($statuses as $status)<th>{{ $status->label() }}</th>@endforeach
                    <th>Команд</th><th>Участников</th><th>Заполняемость</th><th>Присутствие</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($directions as $row)
                    <tr>
                        <td>{{ $row['name'] }}</td>
                        @foreach ($statuses as $status)<td>{{ $row['statuses'][$status->value] ?? 0 }}</td>@endforeach
                        <td>{{ $row['teams'] }}</td>
                        <td>{{ $row['participants'] }}</td>
                        <td>{{ $row['fill'] === null ? '—' : $row['fill'].' %' }}</td>
                        <td>{{ $row['attendance'] === null ? '—' : $row['attendance'].' %' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p>Заполняемость считается без черновиков и отменённых мероприятий, присутствие — только по завершённым.</p>

    <h2>Топ-10 волонтёров</h2>
    <div class="table compact">
        <table>
            <thead><tr><th>Место</th><th>Имя</th><th>Посещено мероприятий</th></tr></thead>
            <tbody>
                @forelse ($top as $volunteer)
                    <tr><td>{{ $loop->iteration }}</td><td>{{ $volunteer->name }}</td><td>{{ $volunteer->visits }}</td></tr>
                @empty
                    <tr><td colspan="3">За период посещений нет.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2>Отчёты по мероприятиям</h2>
    <ul class="card items">
        @forelse ($events as $event)
            <li>
                <a href="/reports/events/{{ $event->id }}">{{ $event->title }}</a>
                — {{ \App\Support\Dates::format($event->starts_at) }}, {{ $event->direction->name }}, {{ $event->status->label() }}
                · <a href="/reports/events/{{ $event->id }}.csv">CSV</a>
            </li>
        @empty
            <li>За период мероприятий нет.</li>
        @endforelse
    </ul>
    {{ $events->links('components.pagination') }}
</x-layout>
