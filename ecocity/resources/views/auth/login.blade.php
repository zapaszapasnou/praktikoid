<x-layout title="Вход">
    <div class="card narrow">
        <h1>Вход</h1>
        <form method="POST" action="/login">
            @csrf 
            <x-field name="email" label="Электронная почта" type="email" />
            <x-field name="password" label="Пароль" type="password" />
            <div class="field check"><label><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Запомнить меня</label></div>
            <button class="btn" type="submit">Войти</button>
        </form>
    </div>
</x-layout>
