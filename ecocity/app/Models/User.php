<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[ObservedBy(AuditObserver::class)]
class User extends Authenticatable
{
    use Notifiable;

    protected $hidden = ['password', 'remember_token'];

    protected $fillable = ['name', 'email', 'phone', 'password'];

    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'password' => 'hashed',
            'is_blocked' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'team_members')->withPivot('is_captain', 'joined_at', 'left_at', 'leave_reason');
    }

    public function teamApplications(): HasMany
    {
        return $this->hasMany(TeamApplication::class);
    }

    public function registrationMembers(): HasMany
    {
        return $this->hasMany(EventRegistrationMember::class);
    }
}
