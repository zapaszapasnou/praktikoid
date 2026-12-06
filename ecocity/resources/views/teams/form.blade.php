<x-layout :title="$team ? 'Редактирование команды «'.$team->name.'»' : 'Новая команда'" description="Название и описание волонтёрской команды EcoCity.">
    <div class="card narrow">
        <h1>{{ $team ? 'Редактирование команды' : 'Новая команда' }}</h1>
        <x-errors />
        <form method="POST" action="{{ $team ? '/teams/'.$team->id : '/teams' }}">
            @csrf
            @if ($team) @method('PUT') @endif
            <div class="field">
                <label for="name">Название (3–50 символов)</label>
                <input id="name" name="name" required minlength="3" maxlength="50" value="{{ old('name', $team?->name) }}"
                    @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @error('name')<p class="error" id="name-error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="description">Описание (до 2000 символов)</label>
                <textarea id="description" name="description" rows="6" maxlength="2000"
                    @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $team?->description) }}</textarea>
                @error('description')<p class="error" id="description-error">{{ $message }}</p>@enderror
            </div>
            <div class="actions">
                <button class="btn">{{ $team ? 'Сохранить' : 'Создать команду' }}</button>
                <a href="{{ $team ? '/teams/'.$team->id : '/teams' }}">Отмена</a>
            </div>
        </form>
    </div>
</x-layout>
