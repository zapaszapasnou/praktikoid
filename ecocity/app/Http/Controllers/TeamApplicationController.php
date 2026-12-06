<?php

namespace App\Http\Controllers;

use App\Http\Requests\RejectTeamApplicationRequest;
use App\Models\Team;
use App\Models\TeamApplication;
use App\Services\TeamApplicationService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TeamApplicationController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private TeamApplicationService $service) {}

    public function store(Request $request, Team $team): RedirectResponse
    {
        $this->authorize('join', Team::class);
        $this->service->submit($team, $request->user());

        return redirect("/teams/{$team->id}")->with('status', 'Заявка подана.');
    }

    public function destroy(TeamApplication $application): RedirectResponse
    {
        $this->authorize('withdraw', $application);
        $this->service->withdraw($application);

        return redirect("/teams/{$application->team_id}")->with('status', 'Заявка отозвана.');
    }

    public function approve(TeamApplication $application): RedirectResponse
    {
        $this->authorize('review', $application);
        $this->service->approve($application);

        return redirect("/teams/{$application->team_id}")->with('status', 'Заявка одобрена.');
    }

    public function reject(RejectTeamApplicationRequest $request, TeamApplication $application): RedirectResponse
    {
        $this->authorize('review', $application);
        $this->service->reject($application, $request->validated('comment'));

        return redirect("/teams/{$application->team_id}")->with('status', 'Заявка отклонена.');
    }
}
