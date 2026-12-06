<x-layout title="Как стать волонтёром" description="Пять шагов и заявка на вступление в сообщество EcoCity.">
    <h1>Как стать волонтёром</h1>
    <ol><li>Ознакомьтесь с деятельностью EcoCity.</li><li>Подайте предварительную заявку или <a href="/register">зарегистрируйтесь</a>.</li><li>Создайте команду или присоединитесь к существующей.</li><li>Выберите мероприятие.</li><li>Участвуйте в составе команды.</li></ol>
    @auth
        <p class="card">Вы уже участник сообщества. <a href="/teams">Перейти к командам</a></p>
    @else
        <form class="card narrow" method="POST" action="/volunteer">
            @csrf
            <h2>Предварительная заявка</h2>
            <x-field name="name" label="Имя и фамилия" />
            <x-field name="email" label="Электронная почта" type="email" />
            @if ($errors->first('email') === __('ecocity.email_taken'))<p><a href="/login">Войти</a></p>@endif
            <x-field name="phone" label="Номер телефона" type="tel" />
            <fieldset @error('format') aria-describedby="format-error" @enderror><legend>Формат участия</legend>
                @foreach (['individual' => 'Индивидуальное участие', 'team' => 'Участие в составе команды'] as $value => $text)
                    <label><input type="radio" name="format" value="{{ $value }}" required @checked(old('format') === $value)> {{ $text }}</label>
                @endforeach
                @error('format')<p class="error" id="format-error">{{ $message }}</p>@enderror
            </fieldset>
            <div class="field">
                <label for="team_name">Название команды (для участия в команде)</label>
                <input id="team_name" name="team_name" maxlength="100" value="{{ old('team_name') }}" @error('team_name') aria-describedby="team-error" @enderror>
                @error('team_name')<p class="error" id="team-error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="direction_id">Предпочтительное направление</label>
                <select id="direction_id" name="direction_id" required @error('direction_id') aria-describedby="direction-error" @enderror>
                    <option value="">Выберите</option>
                    @foreach ($directions as $d)<option value="{{ $d->id }}" @selected(old('direction_id') == $d->id)>{{ $d->name }}</option>@endforeach
                </select>
                @error('direction_id')<p class="error" id="direction-error">{{ $message }}</p>@enderror
            </div>
            <fieldset @error('availability') aria-describedby="availability-error" @enderror><legend>Удобное время (минимум один вариант)</legend>
                @foreach (\App\Http\Requests\VolunteerRequest::AVAILABILITY as $value => $text)
                    <label><input type="checkbox" name="availability[]" value="{{ $value }}" @checked(in_array($value, old('availability', [])))> {{ $text }}</label>
                @endforeach
                @error('availability')<p class="error" id="availability-error">{{ $message }}</p>@enderror
            </fieldset>
            <div class="field">
                <label for="comment">Комментарий</label>
                <textarea id="comment" name="comment" maxlength="1000" @error('comment') aria-describedby="comment-error" @enderror>{{ old('comment') }}</textarea>
                @error('comment')<p class="error" id="comment-error">{{ $message }}</p>@enderror
            </div>
            <div class="trap" aria-hidden="true"><label>Не заполняйте <input name="website" tabindex="-1" autocomplete="off"></label></div>
            <fieldset><label><input type="checkbox" name="consent" value="1" required @checked(old('consent'))> Согласен на обработку персональных данных</label>
                @error('consent')<p class="error">{{ $message }}</p>@enderror
            </fieldset>
            <button class="btn">Отправить заявку</button>
        </form>
    @endauth
</x-layout>
