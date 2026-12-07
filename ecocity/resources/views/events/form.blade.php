@php
    $local = fn ($date) => $date?->copy()->setTimezone(config('ecocity.display_timezone'))->format(\App\Http\Requests\EventRequest::DATE_FORMAT);
    $locked = $event && in_array($event->status, [\App\Enums\EventStatus::RegistrationClosed, \App\Enums\EventStatus::Completed, \App\Enums\EventStatus::Cancelled]);
    // после конфликта версий подставляем актуальную, чтобы повторное сохранение прошло
    $version = $errors->has('version') ? $event?->version : old('version', $event?->version);
@endphp
<x-layout :title="$event ? 'Редактирование: '.$event->title : 'Новое мероприятие'" description="Форма мероприятия EcoCity.">
    <div class="card narrow">
        <h1>{{ $event ? 'Редактирование мероприятия' : 'Новое мероприятие' }}</h1>
        <x-errors />
        @if ($locked)<p>Дата, время и лимит участников в статусе «{{ $event->status->label() }}» не изменяются.</p>@endif

        <form method="POST" action="{{ $event ? '/events/'.$event->id : '/events' }}" enctype="multipart/form-data">
            @csrf
            @if ($event)
                @method('PUT')
                <input type="hidden" name="version" value="{{ $version }}">
            @endif

            <x-field name="title" label="Название" :value="$event?->title" />

            <div class="field">
                <label for="direction_id">Направление</label>
                <select id="direction_id" name="direction_id" required @error('direction_id') aria-describedby="direction_id-error" @enderror>
                    <option value="">Выберите</option>
                    @foreach ($directions as $d)<option value="{{ $d->id }}" @selected(old('direction_id', $event?->direction_id) == $d->id)>{{ $d->name }}</option>@endforeach
                </select>
                @error('direction_id')<p class="error" id="direction_id-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="description">Описание (50–10000 символов)</label>
                <textarea id="description" name="description" rows="8" required minlength="50" maxlength="10000"
                    @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $event?->description) }}</textarea>
                @error('description')<p class="error" id="description-error">{{ $message }}</p>@enderror
            </div>

            <x-field name="location" label="Адрес" :value="$event?->location" />

            @foreach ([
                'starts_at' => 'Начало', 'ends_at' => 'Окончание',
                'registration_starts_at' => 'Начало регистрации', 'registration_ends_at' => 'Окончание регистрации',
            ] as $name => $label)
                <div class="field">
                    <label for="{{ $name }}">{{ $label }}</label>
                    <input type="datetime-local" id="{{ $name }}" name="{{ $name }}" required value="{{ old($name, $local($event?->$name)) }}"
                        @readonly($locked && ! str_starts_with($name, 'registration'))
                        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
                    @error($name)<p class="error" id="{{ $name }}-error">{{ $message }}</p>@enderror
                </div>
            @endforeach

            <div class="field">
                <label for="max_participants">Максимум участников</label>
                <input type="number" id="max_participants" name="max_participants" required min="{{ config('ecocity.min_team_size') }}" max="1000"
                    value="{{ old('max_participants', $event?->max_participants) }}" @readonly($locked)
                    @error('max_participants') aria-invalid="true" aria-describedby="max_participants-error" @enderror>
                @error('max_participants')<p class="error" id="max_participants-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="image">Изображение (JPEG, PNG или WebP, до 2 МБ, не меньше 800×450)</label>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp"
                    @error('image') aria-invalid="true" aria-describedby="image-error" @enderror>
                @error('image')<p class="error" id="image-error">{{ $message }}</p>@enderror
            </div>
            @if ($event?->image_path)
                <p><img class="cover" src="{{ $event->imageUrl() }}" alt="Текущее изображение" width="400" height="225"></p>
                <fieldset><label><input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))> Удалить изображение</label></fieldset>
            @endif

            <div class="actions">
                <button class="btn">Сохранить</button>
                <a href="{{ $event ? '/events/'.$event->id : '/events' }}">Отмена</a>
            </div>
        </form>
    </div>
</x-layout>
