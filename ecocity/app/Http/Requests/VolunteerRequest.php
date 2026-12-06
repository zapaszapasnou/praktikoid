<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesContacts;
use App\Models\User;
use App\Models\VolunteerApplication;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class VolunteerRequest extends FormRequest
{
    use ValidatesContacts;

    public const AVAILABILITY = ['weekday_morning' => 'Будние дни утром', 'weekday_evening' => 'Будние дни вечером', 'weekends' => 'Выходные дни'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // бот заполнил ловушку: ничего не проверяем и не сохраняем
        if ($this->filled('website')) {
            return [];
        }

        return [
            'name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\p{L}\-]+( +[\p{L}\-]+)+$/u'],
            'email' => [...$this->emailRules(), function (string $attribute, string $value, Closure $fail) {
                if (User::where('email', $value)->exists()) {
                    $fail(__('ecocity.email_taken'));
                } elseif (VolunteerApplication::where('email', $value)->where('status', 'pending')->exists()) {
                    $fail(__('ecocity.volunteer_pending'));
                }
            }],
            'phone' => $this->phoneRules(),
            'format' => ['required', 'in:individual,team'],
            'team_name' => ['exclude_unless:format,team', 'required', 'string', 'max:100'],
            'direction_id' => ['required', 'exists:directions,id'],
            'availability' => ['required', 'array', 'min:1'],
            'availability.*' => ['in:'.implode(',', array_keys(self::AVAILABILITY))],
            'comment' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
        ];
    }
}
