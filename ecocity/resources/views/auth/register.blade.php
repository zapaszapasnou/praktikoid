<x-layout title="Регистрация">
    <div class="card narrow">
        <h1>Регистрация</h1>
        <form method="POST" action="/register">
            @csrf 
            <x-field name="name" label="Имя" type="text" />
            <x-field name="email" label="Электронная почта" type="email" />
            <x-field name="phone" label="Телефон" type="tel" />
            <x-field name="password" label="Пароль (от 8 символов, буква и цифра)" type="password" />
            <x-field name="password_confirmation" label="Повторите пароль" type="password" />
            <button class="btn" type="submit">Зарегистрироваться</button>
        </form>
    </div>
</x-layout>
