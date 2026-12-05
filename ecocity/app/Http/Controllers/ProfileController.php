<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\PasswordRequest;
use App\Http\Requests\ProfileRequest;
use App\Models\VolunteerApplication;
use App\Services\PasswordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $rows = $user->registrationMembers()->with('registration.event', 'registration.team')
            ->whereRelation('registration', 'status', RegistrationStatus::Confirmed->value)->get();

        return view('profile.show', [
            'user' => $user,
            'membership' => $user->memberships()->whereNull('left_at')->with('team')->first(),
            'volunteer' => VolunteerApplication::with('direction')->where('user_id', $user->id)->latest()->first(),
            'upcoming' => $rows->filter(fn ($r) => $r->registration->event->ends_at->isFuture()
                && ! in_array($r->registration->event->status, [EventStatus::Completed, EventStatus::Cancelled]))
                ->sortBy('registration.event.starts_at'),
            'history' => $rows->filter(fn ($r) => $r->registration->event->status === EventStatus::Completed)
                ->sortByDesc('registration.event.starts_at'),
        ]);
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        Gate::authorize('update', $request->user());
        $request->user()->update($request->validated());

        return back()->with('status', 'Профиль сохранён.');
    }

    public function password(PasswordRequest $request, PasswordService $service): RedirectResponse
    {
        Gate::authorize('update', $request->user());
        $service->change($request->user(), $request->validated('password'), $request->session()->getId());
        $request->session()->regenerate();

        return redirect()->route('profile.show')->with('status', 'Пароль изменён.');
    }
}
