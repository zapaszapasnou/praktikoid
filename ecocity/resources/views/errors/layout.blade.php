<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — EcoCity</title>
    <meta name="description" content="Страница ошибки EcoCity.">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<header><div class="wrap"><a class="logo" href="/"><img src="/media/logo/ecocity-logo.svg" alt="EcoCity — на главную"></a></div></header>
<main class="wrap"><div class="card narrow"><h1>@yield('title')</h1><p>@yield('text')</p><p><a class="btn" href="/">На главную</a></p></div></main>
</body>
</html>
