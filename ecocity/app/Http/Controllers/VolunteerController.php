<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\VolunteerRequest;
use App\Models\Direction;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Notifications\EcoNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VolunteerController extends Controller
{
    public function create(): View
    {
        return view('volunteer.create', ['directions' => Direction::orderBy('name')->get()]);
    }

    public function store(VolunteerRequest $request): RedirectResponse
    {
        $key = 'volunteer|'.$request->ip();
        abort_if(RateLimiter::tooManyAttempts($key, config('ecocity.volunteer_form_rate_limit')), 429);

        if ($request->filled('website')) {
            $number = VolunteerApplication::max('id') + 1;
        } else {
            try {
                // заявка и уведомления администраторам — одна транзакция
                $number = DB::transaction(function () use ($request) {
                    $application = VolunteerApplication::create($request->safe()->except('consent'));
                    Notification::send(User::where('role', UserRole::Admin)->get(), new EcoNotification(
                        __('ecocity.notify.volunteer_new', ['name' => $application->name]), '/applications'
                    ));

                    return $application->id;
                });
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['email' => __('ecocity.volunteer_pending')]);
            }
        }
        RateLimiter::hit($key, 3600);

        return redirect('/volunteer/thanks')->with('application_number', $number);
    }

    public function thanks(): View|RedirectResponse
    {
        return session()->has('application_number') ? view('volunteer.thanks') : redirect('/volunteer');
    }
}
