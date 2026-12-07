<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\TeamApplication;
use App\Models\TeamInvite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TeamTest extends TestCase
{
    use RefreshDatabase;

    private const INVITE = '/invite/TESTINVITE0000000000000000000000000000001';

    private function application(int $user, string $team): TeamApplication
    {
        return TeamApplication::where('user_id', $this->user($user)->id)->where('team_id', $this->team($team)->id)->firstOrFail();
    }

    /** Пункт 16, сценарий 5. */
    public function test_approval_syncs_registrations_and_cancels_other_applications(): void
    {
        $application = $this->application(28, 'Зелёный патруль');

        $this->actingAs($this->user(1))->post("/team-applications/{$application->id}/approve")->assertSessionHasNoErrors();

        $this->assertSame(6, $this->team('Зелёный патруль')->activeMembers()->count());
        $this->assertSame(13, Event::findOrFail(1)->occupiedSeats());
        $this->assertSame('cancelled', $this->application(28, 'Эко-десант')->status->value);
        $this->assertSame(6, Event::findOrFail(3)->registrations()->where('status', 'waitlist')->firstOrFail()->members()->count());
    }

    /** Пункт 12: превышение лимита откатывает всё, включая уведомления. */
    public function test_approval_over_event_limit_changes_nothing(): void
    {
        $event = $this->makeEvent(['max_participants' => 5]);
        $this->actingAs($this->user(1))->post("/events/{$event->id}/registrations")->assertSessionHasNoErrors();
        $application = $this->application(28, 'Зелёный патруль');
        $notifications = DB::table('notifications')->count();

        $this->post("/team-applications/{$application->id}/approve")->assertSessionHasErrors('roster');

        $this->assertSame('pending', $application->fresh()->status->value);
        $this->assertSame('pending', $this->application(28, 'Эко-десант')->status->value);
        $this->assertSame(5, $this->team('Зелёный патруль')->activeMembers()->count());
        $this->assertSame(5, $event->occupiedSeats());
        $this->assertSame($notifications, DB::table('notifications')->count());
    }

    /** Пункт 13, сценарии 6 и 7. */
    public function test_roster_is_frozen_when_registration_is_closed(): void
    {
        $team = $this->team('Листопад');
        $application = $this->application(27, 'Листопад');

        $this->actingAs($this->user(22))->post("/teams/{$team->id}/leave")->assertSessionHasErrors('roster');
        $this->actingAs($this->user(21))->post("/team-applications/{$application->id}/approve")->assertSessionHasErrors('roster');

        $this->assertSame(3, $team->activeMembers()->count());
    }

    /** Пункт 14. */
    public function test_captain_leave_rules(): void
    {
        $patrol = $this->team('Зелёный патруль');
        $this->actingAs($this->user(1))->post("/teams/{$patrol->id}/leave")->assertSessionHasErrors('reason');

        $single = $this->team('Одиночка');
        $this->actingAs($this->user(26))->post("/teams/{$single->id}/leave")->assertSessionHasNoErrors();
        $this->assertNotNull($single->fresh()->disbanded_at);
    }

    /** Пункт 15, сценарий 16. */
    public function test_expired_and_exhausted_invites_do_not_work(): void
    {
        $this->get('/invite/TESTINVITE0000000000000000000000000000002')->assertNotFound();

        TeamInvite::query()->update(['uses' => config('ecocity.invite_max_uses')]);
        $this->get(self::INVITE)->assertNotFound();
    }

    /** Пункт 15, сценарий 15. */
    public function test_guest_returns_to_invite_after_registration(): void
    {
        $this->get(self::INVITE)->assertOk();
        $this->post('/register', [
            'name' => 'Новый Человек', 'email' => 'new@example.com', 'phone' => '+77019998877',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertRedirect(url(self::INVITE));

        $this->post(self::INVITE)->assertSessionHasNoErrors();
        $this->assertSame(8, $this->team('Чистый берег')->activeMembers()->count());
    }

    /** Пункт 16. */
    public function test_joining_by_invite_cancels_applications(): void
    {
        $this->actingAs($this->user(27))->post(self::INVITE)->assertSessionHasNoErrors();

        $this->assertSame('cancelled', $this->application(27, 'Листопад')->status->value);
    }
}
