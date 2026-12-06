<?php

namespace App\Http\Controllers;

use App\Enums\TeamApplicationStatus;
use App\Enums\UserRole;
use App\Http\Requests\StoreTeamRequest;
use App\Http\Requests\TeamFilterRequest;
use App\Http\Requests\UpdateTeamRequest;
use App\Models\Team;
use App\Services\TeamApplicationService;
use App\Services\TeamDirectoryService;
use App\Services\TeamMembershipService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TeamController extends Controller
{
    use AuthorizesRequests;

    public function index(TeamFilterRequest $request, TeamDirectoryService $teams): View
    {
        $this->authorize('viewAny', Team::class);
        $isAdmin = $request->user()->role === UserRole::Admin;

        return view('teams.index', [
            'teams' => $teams->query($request->validated(), $isAdmin)->paginate(12)->withQueryString(),
            'isAdmin' => $isAdmin,
            'hasTeam' => $request->user()->memberships()->whereNull('left_at')->exists(),
        ]);
    }

    public function show(Request $request, Team $team, TeamApplicationService $applications): View
    {
        $this->authorize('view', $team);
        $user = $request->user();
        $isAdmin = $user->role === UserRole::Admin;
        $isCaptain = $user->can('manage', $team);

        $team->load(['captainMembership.user', 'activeMembers' => fn ($q) => $q->with('user')->orderByDesc('is_captain')->orderBy('joined_at')]);
        $membership = $user->memberships()->whereNull('left_at')->first();

        $data = [
            'team' => $team,
            'isAdmin' => $isAdmin,
            'isCaptain' => $isCaptain,
            'isMember' => $membership?->team_id === $team->id,
            'canApply' => ! $isAdmin && ! $membership && ! $team->disbanded_at,
            'pendingApplication' => null,
            'applyBlocker' => null,
            'registrations' => $team->registrations()->with('event')->withCount('members')
                ->when(! $isAdmin, fn ($q) => $q->where('status', '!=', 'cancelled'))
                ->get()->sortByDesc(fn ($r) => $r->event->starts_at),
        ];

        if ($data['canApply']) {
            $data['pendingApplication'] = $team->applications()->where('user_id', $user->id)->where('status', TeamApplicationStatus::Pending)->first();
            $data['applyBlocker'] = $data['pendingApplication'] ? null : $applications->blocker($team, $user);
        }
        if ($isCaptain) {
            $data['applications'] = $team->applications()->where('status', TeamApplicationStatus::Pending)->with('user')->oldest()->get();
            $data['invites'] = $team->invites()->latest('id')->get();
        }
        if ($isAdmin) {
            $data['history'] = $team->memberships()->with('user')->orderBy('joined_at')->orderBy('id')->get();
        }

        return view('teams.show', $data);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $this->authorize('create', Team::class);
        $current = $request->user()->memberships()->whereNull('left_at')->with('team')->first();

        if ($current) {
            return redirect("/teams/{$current->team_id}")->withErrors(['team' => __('ecocity.already_in_team', ['team' => $current->team->name])]);
        }

        return view('teams.form', ['team' => null]);
    }

    public function store(StoreTeamRequest $request, TeamMembershipService $service): RedirectResponse
    {
        $this->authorize('create', Team::class);
        $team = $service->create($request->user(), $request->validated('name'), $request->validated('description'));

        return redirect("/teams/{$team->id}")->with('status', 'Команда создана. Вы — капитан.');
    }

    public function edit(Team $team): View
    {
        $this->authorize('manage', $team);

        return view('teams.form', compact('team'));
    }

    public function update(UpdateTeamRequest $request, Team $team): RedirectResponse
    {
        $this->authorize('manage', $team);

        try {
            $team->update($request->validated());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => __('ecocity.team_name_taken')]);
        }

        return redirect("/teams/{$team->id}")->with('status', 'Команда сохранена.');
    }
}
