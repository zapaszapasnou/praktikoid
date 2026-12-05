<?php

namespace App\Models;

use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[ObservedBy(AuditObserver::class)]
class Team extends Model
{
    protected $fillable = ['name', 'description'];

    protected function casts(): array
    {
        return [
            'disbanded_at' => 'datetime',
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    public function activeMembers(): HasMany
    {
        return $this->memberships()->whereNull('left_at');
    }

    public function captainMembership(): HasOne
    {
        return $this->hasOne(TeamMember::class)->whereNull('left_at')->where('is_captain', true);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'team_members')->withPivot('is_captain', 'joined_at', 'left_at', 'leave_reason');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(TeamApplication::class);
    }

    public function invites(): HasMany
    {
        return $this->hasMany(TeamInvite::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }
}
