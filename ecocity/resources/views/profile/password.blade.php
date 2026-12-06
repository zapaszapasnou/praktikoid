<x-layout title="Смена пароля">
    <div class="card narrow">
        <h1>Смена пароля</h1>
        <form method="POST" action="/profile/password">
            @csrf @method('PUT')
            <x-field name="current_password" label="Текущий пароль" type="password" />
            <x-field name="password" label="Пароль (от 8 символов, буква и цифра)" type="password" />
            <x-field name="password_confirmation" label="Повторите пароль" type="password" />
            <button class="btn" type="submit">Сменить пароль</button>
        </form>
    </div>
</x-layout>
