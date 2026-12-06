<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Team;
use App\Services\TeamInviteService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Страница приглашения /invite/{token}. */
class InviteController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private TeamInviteService $service) {}

    public function show(Request $request, string $token): Response
    {
        $user = $request->user();
        abort_if($user?->role === UserRole::Admin, 403);

        $invite = $this->service->find($token);
        if (! $invite) {
            return $this->invalid();
        }

        // после входа или регистрации вернуться сюда
        if (! $user) {
            redirect()->setIntendedUrl(url("/invite/$token"));
        }

        return response()->view('invite.show', [
            'team' => $invite->team->load('captainMembership.user')->loadCount('activeMembers'),
            'token' => $token,
            'current' => $user?->memberships()->whereNull('left_at')->with('team')->first(),
        ]);
    }

    public function accept(Request $request, string $token): Response|RedirectResponse
    {
        $this->authorize('join', Team::class);

        $invite = $this->service->find($token);
        if (! $invite || ! $this->service->accept($invite, $request->user())) {
            return $this->invalid();
        }

        return redirect("/teams/{$invite->team_id}")->with('status', "Вы вступили в команду «{$invite->team->name}».");
    }

    private function invalid(): Response
    {
        return response()->view('invite.invalid', status: 404);
    }
}
