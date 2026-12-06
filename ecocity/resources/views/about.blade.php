<x-layout title="О компании" description="Миссия, принципы и направления EcoCity.">
    <h1>О компании</h1>
    <img src="/media/images/about-team.jpg" alt="Команда волонтёров EcoCity">
    <p>EcoCity — компания, организующая экологические мероприятия по уборке городских территорий.</p>
    <h2>Миссия и принципы</h2>
    <p>Чистый город начинается с участия жителей. Мы открыты, работаем командами и заботимся о безопасности участников.</p>
    <h2>Направления</h2>
    <ul>@foreach ($directions as $direction)<li><a href="/events?direction={{ $direction->id }}">{{ $direction->name }}</a> — мероприятий: {{ $direction->events_count }}</li>@endforeach</ul>
    <h2>Зачем нужно волонтёрство</h2>
    <p>Волонтёры возвращают городу чистые парки и берега и подают пример соседям.</p>
    <x-stats :stats="$stats" />
</x-layout>
