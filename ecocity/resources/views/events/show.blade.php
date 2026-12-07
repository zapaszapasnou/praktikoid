@php
    $minutes = (int) $event->starts_at->diffInMinutes($event->ends_at);
    $duration = trim((intdiv($minutes, 60) ? intdiv($minutes, 60).' ч ' : '').($minutes % 60 ? ($minutes % 60).' мин' : ''));
@endphp
<x-layout :title="$event->title.', '.\App\Support\Dates::format($event->starts_at)" :description="$event->excerpt()" :image="$event->imageUrl('full')">
    <h1>{{ $event->title }}</h1>
    <x-errors />

    <article class="card">
        <img class="cover" src="{{ $event->imageUrl('full') }}" alt="Мероприятие «{{ $event->title }}»" width="1200" height="675">
        <p><span class="badge">{{ $event->status->label() }}</span> {{ $event->direction->name }}</p>
        @if ($event->status === \App\Enums\EventStatus::Cancelled)<p class="alert">Причина отмены: {{ $event->cancel_reason }}</p>@endif
        <p class="pre">{{ $event->description }}</p>
        <p>
            Начало: {{ \App\Support\Dates::format($event->starts_at) }}<br>
            Окончание: {{ \App\Support\Dates::format($event->ends_at) }}<br>
            Продолжительность: {{ $duration }}<br>
            Адрес: {{ $event->location }}<br>
            Регистрация: {{ \App\Support\Dates::format($event->registration_starts_at) }} — {{ \App\Support\Dates::format($event->registration_ends_at) }}<br>
            Мест: занято {{ $event->occupied_seats }}, свободно {{ $event->free_seats }} (лимит {{ $event->max_participants }})
        </p>
        @if ($event->status === \App\Enums\EventStatus::RegistrationOpen && $event->registration_starts_at->isFuture())
            <p><strong>Регистрация начнётся {{ \App\Support\Dates::format($event->registration_starts_at) }}</strong></p>
        @endif
    </article>

    @includeIf('events.partials.registration')

    <section class="card">
        <h2>Зарегистрированные команды</h2>
        <ul class="items">
            @forelse ($confirmed as $registration)
                <li>{{ $registration->team->name }} — участников: {{ $registration->members_count }}</li>
            @empty
                <li>Пока нет.</li>
            @endforelse
        </ul>
        <p>В листе ожидания команд: {{ $waitlistLength }}</p>
    </section>

    @if ($isAdmin)
        <section class="card">
            <h2>Управление</h2>
            <div class="actions">
                <a class="btn secondary" href="/events/{{ $event->id }}/edit">Редактировать</a>
                @if ($event->status === \App\Enums\EventStatus::Draft)
                    <form method="POST" action="/events/{{ $event->id }}">
                        @csrf @method('DELETE')
                        <button class="btn danger">Удалить черновик</button>
                    </form>
                @endif
            </div>
            <h3>Смена статуса</h3>
            @if ($transitions)
                <form method="POST" action="/events/{{ $event->id }}/status">
                    @csrf
                    <div class="field">
                        <label for="to">Новый статус</label>
                        <select id="to" name="to" required>
                            <option value="">Выберите</option>
                            @foreach ($transitions as $to)<option value="{{ $to->value }}" @selected(old('to') === $to->value)>{{ $to->label() }}</option>@endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="reason">Причина (обязательна для отмены, от 10 символов)</label>
                        <input id="reason" name="reason" maxlength="500" value="{{ old('to') ? old('reason') : '' }}">
                    </div>
                    <button class="btn">Изменить статус</button>
                </form>
            @else
                <p>Доступных переходов нет.</p>
            @endif
        </section>

        @includeIf('events.partials.registrations-admin')

        <section class="card">
            <h2>История статусов</h2>
            <ul class="items">
                @forelse ($history as $row)
                    <li>{{ \App\Support\Dates::format($row->created_at) }} · {{ $row->user?->name ?? 'Система' }} ·
                        {{ $row->from_status?->label() ?? '—' }} → {{ $row->to_status->label() }}
                        @if ($row->reason)<br>{{ $row->reason }}@endif</li>
                @empty
                    <li>Изменений не было.</li>
                @endforelse
            </ul>
        </section>
    @endif
</x-layout>
