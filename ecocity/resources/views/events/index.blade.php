<x-layout title="Мероприятия" description="Экологические мероприятия EcoCity: уборки парков, водоёмов, улиц и озеленение в Астане.">
    <h1>Экологические мероприятия</h1>
    <p>Выбирайте уборку или посадку и участвуйте всей командой.</p>
    <x-errors />
    @can('create', \App\Models\Event::class)<p><a class="btn" href="/events/new">Создать мероприятие</a></p>@endcan

    <form class="card filters" method="GET" action="/events">
        <label>Направление
            <select name="direction">
                <option value="">Все</option>
                @foreach ($directions as $d)<option value="{{ $d->id }}" @selected(request('direction') == $d->id)>{{ $d->name }}</option>@endforeach
            </select>
        </label>
        <label>Статус
            <select name="status">
                <option value="">Все</option>
                @foreach ($statuses as $s)<option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>@endforeach
            </select>
        </label>
        <label>С даты <input type="date" name="from" value="{{ request('from') }}"></label>
        <label>По дату <input type="date" name="to" value="{{ request('to') }}"></label>
        <label>Название или адрес <input name="q" value="{{ request('q') }}" maxlength="100"></label>
        <label>Сортировка
            <select name="sort">
                <option value="date">По дате проведения</option>
                <option value="seats" @selected(request('sort') === 'seats')>По свободным местам</option>
            </select>
        </label>
        <label><input type="checkbox" name="free" value="1" @checked(request()->boolean('free'))>Только со свободными местами</label>
        <button class="btn">Применить</button>
    </form>

    <div class="grid">
        @forelse ($events as $event)
            <article class="card">
                <img class="cover" src="{{ $event->imageUrl() }}" alt="" width="400" height="225">
                <h2><a href="/events/{{ $event->id }}">{{ $event->title }}</a></h2>
                <p>{{ \Illuminate\Support\Str::limit($event->description, 197) }}</p>
                <p>{{ \App\Support\Dates::format($event->starts_at) }}<br>{{ $event->location }}<br>{{ $event->direction->name }}</p>
                <p><span class="badge">{{ $event->status->label() }}</span><br>занято {{ $event->occupied_seats }}, свободно {{ $event->free_seats }}</p>
                @if ($captainTeamId && ($own = $event->registrations->last()))
                    <p>Ваша команда: <strong>{{ $own->statusLabel() }}</strong></p>
                @endif
                <p><a href="/events/{{ $event->id }}" aria-label="Подробнее: {{ $event->title }}">Подробнее</a></p>
            </article>
        @empty
            <p class="card">Мероприятий не найдено.</p>
        @endforelse
    </div>

    {{ $events->links('components.pagination') }}
</x-layout>
