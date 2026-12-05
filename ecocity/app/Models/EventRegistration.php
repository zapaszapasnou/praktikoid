<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy(AuditObserver::class)]
class EventRegistration extends Model
{
    protected $fillable = ['event_id', 'team_id'];

    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class,
        ];
    }

    /** Подпись по разделу 8.1: для отменённых она хранится в cancel_reason. */
    public function statusLabel(): string
    {
        return $this->status === RegistrationStatus::Cancelled
            ? ($this->cancel_reason ?: $this->status->label())
            : $this->status->label();
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(EventRegistrationMember::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'event_registration_members')->withPivot('attended');
    }
}
