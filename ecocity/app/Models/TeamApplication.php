<?php

namespace App\Models;

use App\Enums\TeamApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamApplication extends Model
{
    protected $fillable = ['team_id', 'user_id'];

    protected function casts(): array
    {
        return [
            'status' => TeamApplicationStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
