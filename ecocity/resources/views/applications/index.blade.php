<x-layout title="Заявки волонтёров" description="Рассмотрение предварительных заявок волонтёров EcoCity.">
    <h1>Заявки волонтёров</h1>
    <x-errors />

    <form class="card filters" method="GET" action="/applications">
        <label>Статус
            <select name="status">
                @foreach (\App\Enums\VolunteerApplicationStatus::cases() as $case)
                    <option value="{{ $case->value }}" @selected($status === $case)>{{ $case->label() }}</option>
                @endforeach
            </select>
        </label>
        <label>Имя или email <input name="q" value="{{ request('q') }}" maxlength="100"></label>
        <button class="btn">Применить</button>
    </form>

    @php($times = ['weekday_morning' => 'будни утром', 'weekday_evening' => 'будни вечером', 'weekends' => 'выходные'])
    @forelse ($applications as $application)
        <article class="card">
            <h2>№{{ $application->id }}. {{ $application->name }} <span class="badge">{{ $application->status->label() }}</span></h2>
            <p>
                {{ $application->email }} · {{ \App\Support\Phone::format($application->phone) }}<br>
                Подана: {{ \App\Support\Dates::format($application->created_at) }}<br>
                Формат: {{ $application->format === 'team' ? 'в составе команды «'.$application->team_name.'»' : 'индивидуальное участие' }}<br>
                Направление: {{ $application->direction->name }}<br>
                Удобное время: {{ collect($application->availability)->map(fn ($v) => $times[$v] ?? $v)->implode(', ') }}
            </p>
            @if ($application->comment)<p class="pre">{{ $application->comment }}</p>@endif

            @if ($application->status === \App\Enums\VolunteerApplicationStatus::Pending)
                @php($failed = (int) old('application_id') === $application->id)
                <div class="actions">
                    <form method="POST" action="/applications/{{ $application->id }}/approve">
                        @csrf
                        <button class="btn">Одобрить</button>
                    </form>
                    <form method="POST" action="/applications/{{ $application->id }}/reject">
                        @csrf
                        <label for="reason-{{ $application->id }}">Причина отказа</label>
                        <input id="reason-{{ $application->id }}" name="reason" required minlength="10" maxlength="1000"
                            value="{{ $failed ? old('reason') : '' }}"
                            @if ($failed && $errors->has('reason')) aria-invalid="true" aria-describedby="reason-error-{{ $application->id }}" @endif>
                        <button class="btn danger">Отклонить</button>
                    </form>
                </div>
                @if ($failed && $errors->has('reason'))<p class="error" id="reason-error-{{ $application->id }}">{{ $errors->first('reason') }}</p>@endif
            @else
                <p>
                    Рассмотрел: {{ $application->reviewer?->name ?? '—' }}@if ($application->reviewed_at), {{ \App\Support\Dates::format($application->reviewed_at) }}@endif
                    @if ($application->reject_reason)<br>Причина отказа: {{ $application->reject_reason }}@endif
                </p>
            @endif
        </article>
    @empty
        <p class="card">Заявок не найдено.</p>
    @endforelse

    {{ $applications->links('components.pagination') }}
</x-layout>
