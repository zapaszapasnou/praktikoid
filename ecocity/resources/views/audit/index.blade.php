<x-layout title="Журнал аудита">
    <h1>Журнал аудита</h1>
    <x-errors />
    <form class="card filters" method="GET" action="/audit">
        <label>Пользователь
            <select name="user">
                <option value="">Все</option>
                <option value="system" @selected(request('user') === 'system')>Система / гость</option>
                @foreach ($actors as $actor)
                    <option value="{{ $actor->id }}" @selected(request('user') == $actor->id)>{{ $actor->name }} ({{ $actor->email }})</option>
                @endforeach
            </select>
        </label>
        @foreach (['type' => ['Тип объекта', $types], 'action' => ['Действие', $actions]] as $name => [$label, $options])
            <label>{{ $label }}
                <select name="{{ $name }}">
                    <option value="">Все</option>
                    @foreach ($options as $value => $text)<option value="{{ $value }}" @selected(request($name) === $value)>{{ $text }}</option>@endforeach
                </select>
            </label>
        @endforeach
        <label>С <input type="date" name="from" value="{{ request('from') }}"></label>
        <label>По <input type="date" name="to" value="{{ request('to') }}"></label>
        <button class="btn">Применить</button>
        <a href="/audit">Сбросить</a>
    </form>
    <div class="table">
        <table>
            <thead><tr><th>Дата и время</th><th>Пользователь</th><th>Действие</th><th>Объект</th><th>Было</th><th>Стало</th><th>IP</th></tr></thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td>{{ \App\Support\Dates::format($log->created_at) }}</td>
                        <td>{{ $log->user?->name ?? 'Система' }}</td>
                        <td>{{ $actions[$log->action] ?? $log->action }}</td>
                        <td>{{ $log->subject_type ? ($types[$log->subject_type] ?? class_basename($log->subject_type)).' №'.$log->subject_id : '—' }}</td>
                        @foreach (['old', 'new'] as $side)
                            <td>
                                @if ($values = $log->details[$side] ?? [])
                                    <pre class="json">{{ json_encode($values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                @else
                                    —
                                @endif
                            </td>
                        @endforeach
                        <td>{{ $log->details['ip'] ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">Записей не найдено.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links('components.pagination') }}
</x-layout>
