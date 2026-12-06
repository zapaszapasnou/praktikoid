<?php

namespace App\Http\Requests\Concerns;

use App\Models\Team;
use Closure;
use Illuminate\Support\Str;

/** Общие правила создания и редактирования команды. */
trait ValidatesTeam
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => Str::squish((string) $this->input('name')),
            // перевод строки в textarea приходит как \r\n и не должен считаться за два символа
            'description' => str_replace("\r\n", "\n", trim((string) $this->input('description'))) ?: null,
        ]);
    }

    protected function teamRules(?Team $ignore = null): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:50', function (string $attribute, string $value, Closure $fail) use ($ignore) {
                // active_name заполнен только у нерасформированных команд
                $taken = Team::where('active_name', Str::lower($value))
                    ->when($ignore, fn ($q) => $q->whereKeyNot($ignore->id))->exists();

                if ($taken) {
                    $fail(__('ecocity.team_name_taken'));
                }
            }],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
