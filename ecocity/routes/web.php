<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventRegistrationController;
use App\Http\Controllers\InviteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\TeamApplicationController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamInviteController;
use App\Http\Controllers\TeamMemberController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VolunteerApplicationController;
use App\Http\Controllers\VolunteerController;
use App\Http\Middleware\EnsureAccountState;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureAccountState::class)->group(function () {
    Route::get('/', [SiteController::class, 'home']);
    Route::get('/about', [SiteController::class, 'about']);
    Route::get('/sitemap.xml', [SiteController::class, 'sitemap']);
    Route::get('/robots.txt', [SiteController::class, 'robots']);
    Route::get('/volunteer', [VolunteerController::class, 'create']);
    Route::post('/volunteer', [VolunteerController::class, 'store'])->middleware('guest');
    Route::get('/volunteer/thanks', [VolunteerController::class, 'thanks']);
    Route::get('/events', [EventController::class, 'index']);

    Route::get('/invite/{token}', [InviteController::class, 'show']);

    Route::middleware('guest')->group(function () {
        Route::view('/register', 'auth.register')->name('register');
        Route::post('/register', [AuthController::class, 'register']);
        Route::view('/login', 'auth.login')->name('login');
        Route::post('/login', [AuthController::class, 'login']);
    });

    Route::middleware('auth')->group(function () {
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/read-all', [NotificationController::class, 'readAll']);
        Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->whereUuid('id');

        Route::get('/audit', [AuditController::class, 'index']);

        Route::get('/reports', [ReportController::class, 'index']);
        Route::get('/reports/events/{event}.csv', [ReportController::class, 'export'])->whereNumber('event');
        Route::get('/reports/events/{event}', [ReportController::class, 'event'])->whereNumber('event');

        Route::get('/users', [UserController::class, 'index']);
        Route::get('/users/export.csv', [UserController::class, 'export']);
        Route::post('/users/{user}/block', [UserController::class, 'block']);
        Route::delete('/users/{user}/block', [UserController::class, 'unblock']);
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::put('/profile', [ProfileController::class, 'update']);
        Route::view('/profile/password', 'profile.password')->name('password.edit');
        Route::put('/profile/password', [ProfileController::class, 'password'])->name('password.update');

        Route::controller(VolunteerApplicationController::class)->group(function () {
            Route::get('/applications', 'index');
            Route::post('/applications/{application}/approve', 'approve')->whereNumber('application');
            Route::post('/applications/{application}/reject', 'reject')->whereNumber('application');
        });

        Route::get('/events/new', [EventController::class, 'create']);
        Route::post('/events', [EventController::class, 'store']);
        Route::controller(EventController::class)->prefix('/events/{event}')->whereNumber('event')->group(function () {
            Route::get('/edit', 'edit');
            Route::put('/', 'update');
            Route::delete('/', 'destroy');
            Route::post('/status', 'status');
        });

        Route::post('/events/{event}/registrations', [EventRegistrationController::class, 'store'])->whereNumber('event');
        Route::post('/events/{event}/waitlist', [EventRegistrationController::class, 'waitlist'])->whereNumber('event');
        Route::post('/events/{event}/attendance', [AttendanceController::class, 'store'])->whereNumber('event');
        Route::delete('/registrations/{registration}', [EventRegistrationController::class, 'destroy'])->whereNumber('registration');
        Route::post('/registrations/{registration}/exclude', [EventRegistrationController::class, 'exclude'])->whereNumber('registration');

        Route::get('/teams', [TeamController::class, 'index']);
        Route::get('/teams/new', [TeamController::class, 'create']);
        Route::post('/teams', [TeamController::class, 'store']);

        Route::prefix('/teams/{team}')->whereNumber(['team', 'member', 'invite'])->group(function () {
            Route::get('/', [TeamController::class, 'show']);
            Route::get('/edit', [TeamController::class, 'edit']);
            Route::put('/', [TeamController::class, 'update']);
            Route::post('/applications', [TeamApplicationController::class, 'store']);
            Route::post('/leave', [TeamMemberController::class, 'leave']);
            Route::delete('/members/{member}', [TeamMemberController::class, 'destroy']);
            Route::put('/captain', [TeamMemberController::class, 'transfer']);
            Route::post('/invites', [TeamInviteController::class, 'store']);
            Route::delete('/invites/{invite}', [TeamInviteController::class, 'destroy']);
        });

        Route::controller(TeamApplicationController::class)->prefix('/team-applications/{application}')->whereNumber('application')->group(function () {
            Route::delete('/', 'destroy');
            Route::post('/approve', 'approve');
            Route::post('/reject', 'reject');
        });

        Route::post('/invite/{token}', [InviteController::class, 'accept']);
    });

    Route::get('/events/{event}', [EventController::class, 'show'])->whereNumber('event');
});

