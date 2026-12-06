<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Http\Requests\EventFilterRequest;
use App\Http\Requests\EventRequest;
use App\Http\Requests\EventStatusRequest;
use App\Models\Direction;
use App\Models\Event;
use App\Services\EventCatalogService;
use App\Services\EventPageService;
use App\Services\EventService;
use App\Services\EventStatusService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    use AuthorizesRequests;

    public function index(EventFilterRequest $request, EventCatalogService $catalog): View
    {
        $this->authorize('viewAny', Event::class);
        $user = $request->user();
        $isAdmin = $user?->role === UserRole::Admin;
        $captainTeamId = $user?->memberships()->whereNull('left_at')->where('is_captain', true)->value('team_id');

        return view('events.index', [
            'events' => $catalog->query($request->validated(), $isAdmin, $captainTeamId)->paginate(9)->withQueryString(),
            'directions' => Direction::orderBy('name')->get(),
            'statuses' => array_filter(EventStatus::cases(), fn ($s) => $isAdmin || $s !== EventStatus::Draft),
            'captainTeamId' => $captainTeamId,
        ]);
    }

    public function show(Request $request, Event $event, EventPageService $page): View
    {
        $this->authorize('view', $event);

        return view('events.show', $page->data($event, $request->user()));
    }

    public function create(): View
    {
        $this->authorize('create', Event::class);

        return view('events.form', ['event' => null, 'directions' => Direction::orderBy('name')->get()]);
    }

    public function store(EventRequest $request, EventService $service): RedirectResponse
    {
        $this->authorize('create', Event::class);
        $event = $service->create($request->eventData(), $request->file('image'));

        return redirect("/events/{$event->id}")->with('status', 'Мероприятие создано как черновик.');
    }

    public function edit(Event $event): View
    {
        $this->authorize('update', $event);

        return view('events.form', ['event' => $event->load('direction'), 'directions' => Direction::orderBy('name')->get()]);
    }

    public function update(EventRequest $request, Event $event, EventService $service): RedirectResponse
    {
        $this->authorize('update', $event);
        $service->update($event, $request->eventData(), (int) $request->validated('version'), $request->file('image'), $request->boolean('remove_image'));

        return redirect("/events/{$event->id}")->with('status', 'Мероприятие сохранено.');
    }

    public function destroy(Event $event, EventService $service): RedirectResponse
    {
        $this->authorize('delete', $event);
        $service->delete($event);

        return redirect('/events')->with('status', 'Черновик удалён.');
    }

    public function status(EventStatusRequest $request, Event $event, EventStatusService $service): RedirectResponse
    {
        $this->authorize('changeStatus', $event);
        $service->change($event, EventStatus::from($request->validated('to')), $request->user(), $request->validated('reason'));

        return redirect("/events/{$event->id}")->with('status', 'Статус изменён.');
    }
}
