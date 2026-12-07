<?php

namespace App\Http\Requests;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Фильтры /audit и /reports. Доступ только администратору (проверяется до валидации). */
class PeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('viewAny', User::class);
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('from'), ['after_or_equal:from'])],
            'user' => ['nullable', 'regex:/^(system|\d+)$/'],
            'type' => ['nullable', 'string', 'max:255'],
            'action' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** Граница периода: день в часовом поясе отображения, переведённый в UTC. */
    public function bound(string $field, ?string $default = null): ?CarbonImmutable
    {
        $value = $this->validated($field) ?: $default;

        if (! $value) {
            return null;
        }
        $date = CarbonImmutable::parse($value, config('ecocity.display_timezone'));

        return ($field === 'to' ? $date->endOfDay() : $date->startOfDay())->utc();
    }
}
