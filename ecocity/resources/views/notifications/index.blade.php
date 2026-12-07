<x-layout title="Уведомления">
    <h1>Уведомления</h1>
    <form method="POST" action="/notifications/read-all">
        @csrf
        <p><button class="btn secondary">Отметить все прочитанными</button></p>
    </form>
    @forelse ($notifications as $notification)
        <article class="card {{ $notification->read_at ? '' : 'unread' }}">
            <p>
                @unless ($notification->read_at)<span class="badge">Новое</span>@endunless
                {{ $notification->data['message'] ?? '' }}
            </p>
            <div class="actions">
                <time datetime="{{ $notification->created_at->toIso8601String() }}">{{ \App\Support\Dates::format($notification->created_at) }}</time>
                @if ($url = $notification->data['url'] ?? null)<a href="{{ $url }}">Перейти</a>@endif
                @unless ($notification->read_at)
                    <form method="POST" action="/notifications/{{ $notification->id }}/read">
                        @csrf
                        <button class="btn">Прочитано</button>
                    </form>
                @endunless
            </div>
        </article>
    @empty
        <p>Уведомлений пока нет.</p>
    @endforelse
    {{ $notifications->links('components.pagination') }}
</x-layout>
