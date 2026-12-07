<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceRequest;
use App\Models\Event;
use App\Services\AttendanceService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;

class AttendanceController extends Controller
{
    use AuthorizesRequests;

    public function store(AttendanceRequest $request, Event $event, AttendanceService $service): RedirectResponse
    {
        $this->authorize('markAttendance', $event);
        $service->save($event, array_map('intval', $request->validated('attended') ?? []));

        return redirect("/events/{$event->id}")->with('status', 'Отметки присутствия сохранены.');
    }
}
