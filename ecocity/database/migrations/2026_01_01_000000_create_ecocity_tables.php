<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('directions', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100)->unique();
        });
        Schema::create('teams', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->dateTime('disbanded_at')->nullable()->index();
            $t->string('active_name', 100)->nullable()->unique()->virtualAs("IF(disbanded_at IS NULL, LOWER(TRIM(REGEXP_REPLACE(name, '[[:space:]]+', ' '))), NULL)");
            $t->timestamps();
        });
        Schema::create('team_members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('team_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->boolean('is_captain')->default(false);
            $t->dateTime('joined_at');
            $t->dateTime('left_at')->nullable();
            $t->string('leave_reason', 50)->nullable();
            $t->unsignedBigInteger('active_user_id')->nullable()->unique()->virtualAs('IF(left_at IS NULL, user_id, NULL)');
            $t->unsignedBigInteger('captain_team_id')->nullable()->unique()->virtualAs('IF(left_at IS NULL AND is_captain = 1, team_id, NULL)');
        });
        Schema::create('team_applications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('team_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->enum('status', ['pending', 'approved', 'rejected', 'withdrawn', 'cancelled'])->default('pending')->index();
            $t->dateTime('reviewed_at')->nullable();
            $t->unsignedBigInteger('pending_user_id')->nullable()->virtualAs("IF(status = 'pending', user_id, NULL)");
            $t->unique(['team_id', 'pending_user_id']);
            $t->timestamps();
        });
        Schema::create('team_invites', function (Blueprint $t) {
            $t->id();
            $t->foreignId('team_id')->constrained();
            $t->foreignId('created_by')->constrained('users');
            $t->char('token_hash', 64)->unique();
            $t->unsignedInteger('max_uses');
            $t->unsignedInteger('uses')->default(0);
            $t->dateTime('expires_at')->index();
            $t->dateTime('revoked_at')->nullable();
            $t->timestamps();
        });
        Schema::create('events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('direction_id')->constrained();
            $t->string('title');
            $t->text('description');
            $t->string('location');
            $t->string('image_path')->nullable();
            $t->enum('status', ['draft', 'registration_open', 'registration_closed', 'completed', 'cancelled'])->default('draft')->index();
            $t->dateTime('starts_at')->index();
            $t->dateTime('ends_at');
            $t->dateTime('registration_starts_at');
            $t->dateTime('registration_ends_at');
            $t->unsignedInteger('max_participants');
            $t->string('cancel_reason', 500)->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });
        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_limit CHECK (max_participants > 0), ADD CONSTRAINT chk_events_time CHECK (ends_at > starts_at), ADD CONSTRAINT chk_events_reg CHECK (registration_ends_at >= registration_starts_at)');
        Schema::create('event_status_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('event_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained();
            $t->string('from_status', 30)->nullable();
            $t->string('to_status', 30);
            $t->string('reason', 500)->nullable();
            $t->dateTime('created_at');
        });
        Schema::create('event_registrations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('event_id')->constrained();
            $t->foreignId('team_id')->constrained();
            $t->enum('status', ['confirmed', 'waitlist', 'cancelled'])->index();
            $t->string('cancel_reason', 500)->nullable();
            $t->unsignedBigInteger('active_team_id')->nullable()->virtualAs("IF(status <> 'cancelled', team_id, NULL)");
            $t->unique(['event_id', 'active_team_id']);
            $t->timestamps();
        });
        Schema::create('event_registration_members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('event_registration_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained();
            $t->boolean('attended')->nullable()->index();
            $t->unique(['event_registration_id', 'user_id'], 'erm_unique');
        });
        Schema::create('volunteer_applications', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100)->index();
            $t->string('email')->index();
            $t->string('phone', 12);
            $t->enum('format', ['individual', 'team']);
            $t->string('team_name', 100)->nullable();
            $t->foreignId('direction_id')->constrained();
            $t->json('availability');
            $t->string('comment', 1000)->nullable();
            $t->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $t->string('reject_reason', 1000)->nullable();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->foreignId('reviewed_by')->nullable()->constrained('users');
            $t->dateTime('reviewed_at')->nullable();
            $t->string('pending_email')->nullable()->unique()->virtualAs("IF(status = 'pending', LOWER(email), NULL)");
            $t->timestamps();
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->string('action', 100)->index();
            $t->nullableMorphs('subject');
            $t->json('details')->nullable();
            $t->dateTime('created_at')->index();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'notifications', 'volunteer_applications', 'event_registration_members', 'event_registrations', 'event_status_histories', 'events', 'team_invites', 'team_applications', 'team_members', 'teams', 'directions'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
