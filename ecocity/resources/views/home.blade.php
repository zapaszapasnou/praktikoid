<x-layout title="Главная">
    <section class="card">
        <h1>Сделаем город чище вместе</h1>
        <p>EcoCity организует уборки парков, скверов, улиц и берегов водоёмов.</p>
        <p><a class="btn" href="{{ $cta[0] }}">{{ $cta[1] }}</a></p>
        <img src="/media/images/hero.jpg" alt="Волонтёры на уборке">
    </section>
    <h2>Миссия и цели</h2>
    <p>Мы вовлекаем жителей в заботу о городе: убираем территории, сажаем деревья и учим сортировать отходы.</p>
    <h2>Почему стоит участвовать</h2>
    <ul><li>Реальная польза для своего района.</li><li>Новые знакомства и работа в команде.</li><li>Инвентарь и перчатки выдаются на месте.</li></ul>
    <h2>Предстоящие мероприятия</h2>
    <div class="grid">
        @forelse ($events as $event)
            <article class="card">
                <img class="cover" src="{{ $event->imageUrl() }}" alt="" width="400" height="225">
                <h3>{{ $event->title }}</h3>
                <p>{{ \Illuminate\Support\Str::limit($event->description, 197) }}</p>
                <p>{{ $event->starts_at->timezone(config('ecocity.display_timezone'))->format(config('ecocity.datetime_format')) }}, {{ $event->location }}<br>{{ $event->direction->name }} · {{ $event->status->label() }}</p>
                <a href="/events/{{ $event->id }}">Подробнее</a>
            </article>
        @empty
            <p>Скоро здесь появятся новые мероприятия.</p>
        @endforelse
    </div>
    <p><a href="/events">Все экологические мероприятия</a></p>
    <x-stats :stats="$stats" />
    @guest<p class="card">Хотите помогать городу? <a href="/volunteer">Станьте волонтёром</a>.</p>@endguest
</x-layout>
