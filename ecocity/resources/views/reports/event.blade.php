<x-layout :title="'Отчёт: '.$event->title">
    <h1>Отчёт: {{ $event->title }}</h1>
    <p>{{ \App\Support\Dates::format($event->starts_at) }} · {{ $event->direction->name }} · {{ $event->status->label() }}</p>
    <p class="actions">
        <a class="btn" href="/reports/events/{{ $event->id }}.csv">Экспорт CSV</a>
        <a href="/reports">К отчётам</a>
    </p>

    <div class="grid">
        @foreach ($totals as $label => $value)
            <div class="card"><span class="stat">{{ $value }}</span>{{ $label }}</div>
        @endforeach
    </div>

    @forelse ($registrations as $registration)
        <h2>{{ $registration->team->name }}</h2>
        <div class="table compact">
            <table>
                <thead><tr><th>Участник</th><th>Email</th><th>Присутствие</th></tr></thead>
                <tbody>
                    @foreach ($registration->members as $member)
                        <tr>
                            <td>{{ $member->user->name }}</td>
                            <td>{{ $member->user->email }}</td>
                            <td>{{ $member->attended === null ? 'Не отмечено' : ($member->attended ? 'Присутствовал' : 'Отсутствовал') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <p>Подтверждённых регистраций нет.</p>
    @endforelse
</x-layout>
