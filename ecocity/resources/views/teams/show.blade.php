<x-layout :title="'Команда «'.$team->name.'»'" :description="'Состав и мероприятия волонтёрской команды «'.$team->name.'».'">
    <h1>{{ $team->name }}</h1>
    <x-errors />

    <section class="card" aria-label="О команде">
        @if ($team->disbanded_at)<p><span class="badge">Расформирована {{ \App\Support\Dates::format($team->disbanded_at) }}</span></p>@endif
        @if ($team->description)<p class="pre">{{ $team->description }}</p>@else<p>Описание не добавлено.</p>@endif
        <p>Капитан: {{ $team->captainMembership?->user->name ?? '—' }}</p>

        @if ($isCaptain)<p><a href="/teams/{{ $team->id }}/edit">Редактировать название и описание</a></p>@endif

        @if ($pendingApplication)
            <p>Ваша заявка от {{ \App\Support\Dates::format($pendingApplication->created_at) }} на рассмотрении.</p>
            <form method="POST" action="/team-applications/{{ $pendingApplication->id }}">
                @csrf @method('DELETE')
                <button class="btn secondary">Отозвать заявку</button>
            </form>
        @elseif ($canApply && $applyBlocker)
            <p>{{ $applyBlocker }}</p>
        @elseif ($canApply)
            <form method="POST" action="/teams/{{ $team->id }}/applications">
                @csrf
                <button class="btn">Подать заявку</button>
            </form>
        @endif

        @if ($isMember)
            <form method="POST" action="/teams/{{ $team->id }}/leave">
                @csrf
                <button class="btn danger">Покинуть команду</button>
            </form>
            @if ($isCaptain && $team->activeMembers->count() === 1)<p>Вы единственный участник: при выходе команда будет расформирована.</p>@endif
        @endif
    </section>

    <section class="card">
        <h2>Участники ({{ $team->activeMembers->count() }} из {{ config('ecocity.max_team_size') }})</h2>
        <ul class="items">
            @forelse ($team->activeMembers as $member)
                <li class="actions">
                    <span>{{ $member->user->name }} @if ($member->is_captain)<span class="badge">Капитан</span>@endif
                        · в команде с {{ \App\Support\Dates::format($member->joined_at) }}</span>
                    @if ($isCaptain && ! $member->is_captain)
                        <form method="POST" action="/teams/{{ $team->id }}/members/{{ $member->id }}">
                            @csrf @method('DELETE')
                            <button class="btn danger" aria-label="Исключить: {{ $member->user->name }}">Исключить</button>
                        </form>
                    @endif
                </li>
            @empty
                <li>В команде нет участников.</li>
            @endforelse
        </ul>
    </section>

    @if ($isCaptain)
        <section class="card">
            <h2>Заявки на вступление</h2>
            <ul class="items">
                @forelse ($applications as $application)
                    <li>
                        <p>{{ $application->user->name }} · {{ \App\Support\Dates::format($application->created_at) }}</p>
                        <div class="actions">
                            <form method="POST" action="/team-applications/{{ $application->id }}/approve">
                                @csrf
                                <button class="btn" aria-label="Одобрить заявку: {{ $application->user->name }}">Одобрить</button>
                            </form>
                            <form method="POST" action="/team-applications/{{ $application->id }}/reject">
                                @csrf
                                <label for="comment-{{ $application->id }}">Комментарий (необязательно)</label>
                                <input id="comment-{{ $application->id }}" name="comment" maxlength="500">
                                <button class="btn danger" aria-label="Отклонить заявку: {{ $application->user->name }}">Отклонить</button>
                            </form>
                        </div>
                    </li>
                @empty
                    <li>Новых заявок нет.</li>
                @endforelse
            </ul>
        </section>

        <section class="card" id="invites">
            <h2>Приглашения</h2>
            @if (session('invite_link'))
                <div class="field">
                    <label for="invite-link">Новая ссылка. Скопируйте сейчас: повторно она показана не будет.</label>
                    <input class="copy" id="invite-link" readonly value="{{ \Illuminate\Support\Facades\Crypt::decryptString(session('invite_link')) }}">
                </div>
            @endif
            <form method="POST" action="/teams/{{ $team->id }}/invites">
                @csrf
                <button class="btn">Создать приглашение</button>
            </form>
            @if ($invites->isNotEmpty())
                <div class="table compact">
                    <table>
                        <thead><tr><th>Создано</th><th>Действует до</th><th>Использовано</th><th>Статус</th><th>Действие</th></tr></thead>
                        <tbody>
                            @foreach ($invites as $invite)
                                <tr>
                                    <td>{{ \App\Support\Dates::format($invite->created_at) }}</td>
                                    <td>{{ \App\Support\Dates::format($invite->expires_at) }}</td>
                                    <td>{{ (int) $invite->uses }} из {{ $invite->max_uses }}</td>
                                    <td>{{ $invite->statusLabel() }}</td>
                                    <td>
                                        @if ($invite->isUsable())
                                            <form method="POST" action="/teams/{{ $team->id }}/invites/{{ $invite->id }}">
                                                @csrf @method('DELETE')
                                                <button class="btn danger">Отозвать</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if ($team->activeMembers->count() > 1)
            <section class="card narrow">
                <h2>Передача капитанства</h2>
                <form method="POST" action="/teams/{{ $team->id }}/captain">
                    @csrf @method('PUT')
                    <div class="field">
                        <label for="member_id">Новый капитан</label>
                        <select id="member_id" name="member_id" required @error('member_id') aria-describedby="member-error" @enderror>
                            <option value="">Выберите участника</option>
                            @foreach ($team->activeMembers->where('is_captain', false) as $member)
                                <option value="{{ $member->id }}" @selected((int) old('member_id') === $member->id)>{{ $member->user->name }}</option>
                            @endforeach
                        </select>
                        @error('member_id')<p class="error" id="member-error">{{ $message }}</p>@enderror
                    </div>
                    <x-field name="current_password" label="Ваш текущий пароль" type="password" />
                    <button class="btn">Передать права</button>
                </form>
            </section>
        @endif
    @endif

    <section class="card">
        <h2>Регистрации на мероприятия</h2>
        <ul class="items">
            @forelse ($registrations as $registration)
                <li>
                    <a href="/events/{{ $registration->event_id }}">{{ $registration->event->title }}</a>
                    · {{ \App\Support\Dates::format($registration->event->starts_at) }}
                    · <span class="badge">{{ $registration->statusLabel() }}</span>
                    · участников: {{ $registration->members_count }}
                </li>
            @empty
                <li>Команда пока не регистрировалась.</li>
            @endforelse
        </ul>
    </section>

    @if ($isAdmin)
        <section class="card">
            <h2>История членства</h2>
            <div class="table compact">
                <table>
                    <thead><tr><th>Участник</th><th>Вступил</th><th>Вышел</th><th>Причина</th></tr></thead>
                    <tbody>
                        @foreach ($history as $row)
                            <tr>
                                <td>{{ $row->user->name }} @if ($row->is_captain && ! $row->left_at)(Капитан)@endif</td>
                                <td>{{ \App\Support\Dates::format($row->joined_at) }}</td>
                                <td>{{ $row->left_at ? \App\Support\Dates::format($row->left_at) : '—' }}</td>
                                <td>{{ $row->leave_reason ? (\App\Enums\LeaveReason::tryFrom($row->leave_reason)?->label() ?? $row->leave_reason) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</x-layout>
