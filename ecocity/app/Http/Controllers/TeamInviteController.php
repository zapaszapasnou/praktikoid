<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\TeamInvite;
use App\Services\TeamInviteService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class TeamInviteController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private TeamInviteService $service) {}

    public function store(Request $request, Team $team): RedirectResponse
    {
        $this->authorize('manage', $team);
        $token = $this->service->create($team, $request->user());

        // сессии лежат в БД, поэтому одноразовую ссылку передаём только в зашифрованном виде
        return redirect("/teams/{$team->id}#invites")
            ->with('invite_link', Crypt::encryptString(url("/invite/$token")))
            ->with('status', 'Приглашение создано.');
    }

    public function destroy(Team $team, TeamInvite $invite): RedirectResponse
    {
        $this->authorize('manage', $team);
        abort_unless($invite->team_id === $team->id, 404);
        $this->service->revoke($invite);

        return redirect("/teams/{$team->id}#invites")->with('status', 'Приглашение отозвано.');
    }
}
