<?php

namespace App\Models;

use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy(AuditObserver::class)]
class TeamInvite extends Model
{
    protected $fillable = ['team_id', 'created_by', 'token_hash', 'max_uses', 'expires_at'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'uses' => 'integer',
            'max_uses' => 'integer',
        ];
    }

    public function isUsable(): bool
    {
        return $this->statusLabel() === 'Действует';
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->revoked_at !== null => 'Отозвано',
            ! $this->expires_at->isFuture() => 'Просрочено',
            (int) $this->uses >= $this->max_uses => 'Исчерпано',
            default => 'Действует',
        };
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
