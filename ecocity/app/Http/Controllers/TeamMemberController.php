<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransferCaptaincyRequest;
use App\Models\Team;
use App\Models\TeamMember;
use App\Services\TeamMembershipService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TeamMemberController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private TeamMembershipService $service) {}

    public function leave(Request $request, Team $team): RedirectResponse
    {
        $this->authorize('leave', $team);
        $this->service->leave($team, $request->user());

        return redirect('/teams')->with('status', "Вы покинули команду «{$team->name}».");
    }

    public function destroy(Request $request, Team $team, TeamMember $member): RedirectResponse
    {
        $this->authorize('manage', $team);
        // IDOR: участник должен принадлежать этой команде
        abort_unless($member->team_id === $team->id, 404);
        $this->service->remove($team, $member, $request->user());

        return redirect("/teams/{$team->id}")->with('status', 'Участник исключён.');
    }

    public function transfer(TransferCaptaincyRequest $request, Team $team): RedirectResponse
    {
        $this->authorize('manage', $team);
        $this->service->transferCaptaincy($team, $request->user(), (int) $request->validated('member_id'));

        return redirect("/teams/{$team->id}")->with('status', 'Права капитана переданы.');
    }
}
