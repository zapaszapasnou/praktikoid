@props(['title', 'description' => 'EcoCity — волонтёрские экологические мероприятия в Астане.', 'image' => '/media/images/hero.jpg'])
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — EcoCity</title>
    <meta name="description" content="{{ $description }}">
    @php
        $query = request()->query();
        if (($query['page'] ?? null) === '1') { unset($query['page']); }
        $canonical = url()->current().($query ? '?'.http_build_query($query) : '');
    @endphp
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:title" content="{{ $title }} — EcoCity">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:image" content="{{ url($image) }}">
    <meta property="og:url" content="{{ $canonical }}">
    <link rel="icon" href="/media/logo/ecocity-emblem.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<a class="skip" href="#content">Перейти к содержимому</a>
<header>
    <div class="wrap">
        <a class="logo" href="/"><img src="/media/logo/ecocity-logo.svg" alt="EcoCity — на главную"></a>
        <nav class="desktop" aria-label="Основная навигация">@include('components.menu')</nav>
        <details class="mobile">
            <summary>Меню</summary>
            <nav aria-label="Мобильная навигация">@include('components.menu')</nav>
        </details>
    </div>
</header>
<main id="content" class="wrap">
    @if (session('status'))<p class="flash" role="status">{{ session('status') }}</p>@endif
    @if (session('warning'))<p class="warning" role="alert">{{ session('warning') }}</p>@endif
    {{ $slot }}
</main>
<footer>
    <div class="wrap">
        <p>г. Астана, ул. Кенесары, 40, офис 12<br><a href="tel:+77172551234">+7 (7172) 55-12-34</a><br><a href="mailto:info@ecocity.kz">info@ecocity.kz</a></p>
        <p><a href="/about">О компании</a> · <a href="/events">Мероприятия</a> · <a href="/volunteer">Стать волонтёром</a> · <a href="https://instagram.com/ecocity">Instagram</a></p>
        <p>© {{ now(config('ecocity.display_timezone'))->year }} EcoCity</p>
    </div>
</footer>
</body>
</html>
