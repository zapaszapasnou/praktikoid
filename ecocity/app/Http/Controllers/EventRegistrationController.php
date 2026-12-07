<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExcludeRegistrationRequest;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventRegistrationService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EventRegistrationController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private EventRegistrationService $service) {}

    public function store(Request $request, Event $event): RedirectResponse
    {
        $this->authorize('view', $event);
        $this->authorize('register', $event);
        $this->service->register($event, $request->user());

        return redirect("/events/{$event->id}")->with('status', 'Регистрация команды подтверждена.');
    }

    public function waitlist(Request $request, Event $event): RedirectResponse
    {
        $this->authorize('view', $event);
        $this->authorize('register', $event);
        $this->service->joinWaitlist($event, $request->user());

        return redirect("/events/{$event->id}")->with('status', 'Команда поставлена в лист ожидания.');
    }

    public function destroy(EventRegistration $registration): RedirectResponse
    {
        $this->authorize('cancel', $registration);
        $this->service->cancel($registration);

        return redirect("/events/{$registration->event_id}")->with('status', 'Регистрация отменена.');
    }

    public function exclude(ExcludeRegistrationRequest $request, EventRegistration $registration): RedirectResponse
    {
        $this->authorize('exclude', $registration);
        $this->service->exclude($registration, $request->validated('reason'));

        return redirect("/events/{$registration->event_id}")->with('status', 'Команда исключена из мероприятия.');
    }
}
