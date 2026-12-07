<?php

namespace Tests\Feature;

use App\Mail\VolunteerApproved;
use App\Models\AuditLog;
use App\Models\VolunteerApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class VolunteerAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    /** Пункт 17. */
    public function test_approval_creates_user_sends_mail_and_team_application(): void
    {
        Mail::fake();
        $application = VolunteerApplication::where('email', 'temirova@example.com')->firstOrFail();

        $this->actingAs($this->admin())->post("/applications/{$application->id}/approve")->assertSessionHasNoErrors();

        $user = $application->fresh()->user;
        $this->assertNotNull($user);
        Mail::assertSent(VolunteerApproved::class, fn ($mail) => $mail->hasTo('temirova@example.com'));
        $this->assertDatabaseHas('team_applications', ['user_id' => $user->id, 'team_id' => $this->team('Листопад')->id, 'status' => 'pending']);
    }

    public function test_admins_are_notified_about_new_volunteer(): void
    {
        $before = $this->admin()->notifications()->count();

        $this->post('/volunteer', [
            'name' => 'Иван Петров', 'email' => 'ivan@example.com', 'phone' => '+77019998877', 'format' => 'individual',
            'direction_id' => 1, 'availability' => ['weekends'], 'consent' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame($before + 1, $this->admin()->notifications()->count());
    }

    public function test_foreign_notification_is_404(): void
    {
        $id = $this->user(1)->unreadNotifications()->firstOrFail()->id;

        $this->actingAs($this->user(2))->post("/notifications/$id/read")->assertNotFound();
        $this->actingAs($this->user(1))->post("/notifications/$id/read")->assertRedirect();
        $this->post('/notifications/read-all')->assertRedirect();

        $this->assertSame(0, $this->user(1)->unreadNotifications()->count());
    }

    public function test_audit_has_logins_without_passwords_and_is_immutable(): void
    {
        $this->post('/login', ['email' => 'admin@ecocity.wsk', 'password' => 'wrong-password']);
        $this->post('/login', ['email' => 'admin@ecocity.wsk', 'password' => 'adminpass']);

        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.failed']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login']);
        $json = AuditLog::all()->toJson();
        $this->assertStringNotContainsString('wrong-password', $json);
        $this->assertStringNotContainsString('$2y$', $json);
        $this->get('/audit')->assertOk()->assertSee('Неудачная попытка входа');

        $this->expectException(\LogicException::class);
        AuditLog::firstOrFail()->delete();
    }

    public function test_reports_and_csv(): void
    {
        $this->actingAs($this->admin());
        $this->get('/reports')->assertOk()->assertViewHas('top', fn ($top) => $top->count() === 10);
        $this->get('/reports/events/5')->assertOk();

        $csv = $this->get('/reports/events/5.csv')->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFКоманда;Участник", $csv);
    }
}
