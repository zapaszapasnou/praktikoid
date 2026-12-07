@php
    $open = $event->acceptsRosterChanges();
    $started = ! $event->registration_starts_at->isFuture();
@endphp
@if (! $isAdmin)
    <section class="card">
        <h2>Участие команды</h2>
        @guest
            <p><a href="/login">Войдите</a>, чтобы зарегистрировать команду.</p>
        @else
            @if (! $membership)
                <p>Участвовать можно только в составе команды. <a href="/teams">Найти команду</a></p>
            @elseif ($own)
                <p>Команда «{{ $membership->team->name }}»: <span class="badge">{{ $own->statusLabel() }}</span></p>
                @isset($position)<p>Позиция в листе ожидания: {{ $position }}</p>@endisset
                <p>{{ $own->members->contains('user_id', auth()->id()) ? 'Вы входите в состав регистрации.' : 'Вы не входите в состав регистрации.' }}</p>
                @if ($membership->is_captain)
                    @if ($open)
                        <form method="POST" action="/registrations/{{ $own->id }}">
                            @csrf @method('DELETE')
                            <button class="btn danger">{{ $own->status === \App\Enums\RegistrationStatus::Waitlist ? 'Выйти из листа ожидания' : 'Отменить регистрацию' }}</button>
                        </form>
                    @elseif (! in_array($event->status, [\App\Enums\EventStatus::Completed, \App\Enums\EventStatus::Cancelled]))
                        <p>Регистрация закрыта: отменить участие может только администратор.</p>
                    @endif
                @endif
            @else
                <p>Команда «{{ $membership->team->name }}» не зарегистрирована.</p>
                @if ($latest)<p>Предыдущая регистрация: {{ $latest->statusLabel() }}</p>@endif
                @if ($membership->is_captain && $started)
                    @if ($blocker)
                        <p>{{ $blocker }}</p>
                    @elseif ($size <= $event->free_seats)
                        <form method="POST" action="/events/{{ $event->id }}/registrations">
                            @csrf
                            <button class="btn">Зарегистрировать команду ({{ $size }} чел.)</button>
                        </form>
                    @else
                        <p>{{ __('ecocity.no_seats', ['required' => $size, 'available' => $event->free_seats]) }}</p>
                        <form method="POST" action="/events/{{ $event->id }}/waitlist">
                            @csrf
                            <button class="btn">Встать в лист ожидания</button>
                        </form>
                    @endif
                @endif
            @endif
        @endguest
    </section>
@endif
