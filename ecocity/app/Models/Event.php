<?php

namespace App\Models;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[ObservedBy(AuditObserver::class)]
class Event extends Model
{
    /** Подзапрос занятых мест (раздел 8.2): люди в подтверждённых регистрациях. */
    public const OCCUPIED_SQL = "(select count(*) from event_registration_members m
        inner join event_registrations r on r.id = m.event_registration_id
        where r.event_id = events.id and r.status = 'confirmed')";

    protected $fillable = ['direction_id', 'title', 'description', 'location', 'image_path', 'starts_at', 'ends_at', 'registration_starts_at', 'registration_ends_at', 'max_participants'];

    protected function casts(): array
    {
        return [
            'status' => EventStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_starts_at' => 'datetime',
            'registration_ends_at' => 'datetime',
            'max_participants' => 'integer',
            'version' => 'integer',
        ];
    }

    /** Добавляет occupied_seats и free_seats одним запросом (без N+1). */
    public function scopeWithSeats(Builder $query): void
    {
        $query->select('events.*')
            ->selectRaw(self::OCCUPIED_SQL.' as occupied_seats')
            ->selectRaw('greatest(cast(events.max_participants as signed) - '.self::OCCUPIED_SQL.', 0) as free_seats');
    }

    /** Регистрация открыта и период не истёк (даже если планировщик не запущен). */
    public function acceptsRosterChanges(): bool
    {
        return $this->status === EventStatus::RegistrationOpen && $this->registration_ends_at->isFuture();
    }

    /** Состав подтверждённых регистраций зафиксирован: менять команду нельзя. */
    public function rosterFrozen(): bool
    {
        return $this->status === EventStatus::RegistrationClosed
            || ($this->status === EventStatus::RegistrationOpen && ! $this->registration_ends_at->isFuture());
    }

    public function occupiedSeats(): int
    {
        return EventRegistrationMember::whereHas('registration', fn ($q) => $q
            ->where('event_id', $this->id)->where('status', RegistrationStatus::Confirmed))->count();
    }

    /** Загруженное изображение или заглушка направления. $size: preview | full */
    public function imageUrl(string $size = 'preview'): string
    {
        if ($this->image_path) {
            return "/storage/{$this->image_path}-{$size}.webp";
        }

        $name = mb_strtolower($this->direction->name);
        $stub = match (true) {
            str_contains($name, 'парк') => 'event-park',
            str_contains($name, 'водо') => 'event-river',
            str_contains($name, 'улиц') => 'event-street',
            str_contains($name, 'озелен') => 'event-greening',
            default => 'event-sorting',
        };

        return "/media/images/$stub.jpg";
    }

    /** meta description: без HTML, не более $limit символов, по границе слова. */
    public function excerpt(int $limit = 160): string
    {
        $text = Str::squish(strip_tags($this->description));

        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        $cut = mb_substr($text, 0, $limit);
        $space = mb_strrpos($cut, ' ');

        return rtrim(mb_substr($cut, 0, $space ?: $limit - 1), ' .,;:—-').'…';
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(EventStatusHistory::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'event_registrations')->withPivot('status', 'cancel_reason');
    }
}
