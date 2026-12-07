@php($finished = in_array($event->status, [\App\Enums\EventStatus::Completed, \App\Enums\EventStatus::Cancelled]))
<section class="card">
    <h2>Все регистрации</h2>
    @if ($registrations->isEmpty())
        <p>Регистраций нет.</p>
    @else
        <div class="table">
            <table>
                <thead><tr><th>Команда</th><th>Статус</th><th>Состав</th><th>Подана</th><th>Исключение</th></tr></thead>
                <tbody>
                    @foreach ($registrations as $registration)
                        <tr>
                            <td><a href="/teams/{{ $registration->team_id }}">{{ $registration->team->name }}</a></td>
                            <td>{{ $registration->statusLabel() }}</td>
                            <td>{{ $registration->members->map->user->pluck('name')->implode(', ') }} ({{ $registration->members->count() }})</td>
                            <td>{{ \App\Support\Dates::format($registration->created_at) }}</td>
                            <td>
                                @if (! $finished && $registration->status !== \App\Enums\RegistrationStatus::Cancelled)
                                    <form method="POST" action="/registrations/{{ $registration->id }}/exclude">
                                        @csrf
                                        <input name="reason" required maxlength="400" placeholder="Причина" aria-label="Причина исключения команды {{ $registration->team->name }}">
                                        <button class="btn danger">Исключить</button>
                                    </form>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

@if ($event->status === \App\Enums\EventStatus::Completed)
    <section class="card">
        <h2>Присутствие</h2>
        @if (! $attendanceEditable)<p>Срок изменения отметок истёк, доступен только просмотр.</p>@endif
        <form method="POST" action="/events/{{ $event->id }}/attendance">
            @csrf
            @foreach ($registrations->where('status', \App\Enums\RegistrationStatus::Confirmed) as $registration)
                <fieldset @disabled(! $attendanceEditable)>
                    <legend>{{ $registration->team->name }}</legend>
                    @foreach ($registration->members as $member)
                        <label><input type="checkbox" name="attended[]" value="{{ $member->id }}" @checked($member->attended)> {{ $member->user->name }}</label>
                    @endforeach
                </fieldset>
            @endforeach
            @if ($attendanceEditable)<button class="btn">Сохранить отметки</button>@endif
        </form>
    </section>
@endif
