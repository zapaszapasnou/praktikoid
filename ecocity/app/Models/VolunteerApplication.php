<?php

namespace App\Models;

use App\Enums\VolunteerApplicationStatus;
use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy(AuditObserver::class)]
class VolunteerApplication extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'format', 'team_name', 'direction_id', 'availability', 'comment'];

    protected function casts(): array
    {
        return [
            'status' => VolunteerApplicationStatus::class,
            'availability' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
