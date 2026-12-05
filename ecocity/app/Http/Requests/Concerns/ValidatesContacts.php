<?php

namespace App\Http\Requests\Concerns;

use App\Support\Phone;
use Illuminate\Support\Str;

/** Общие правила email и телефона для /register, /profile и /volunteer. */
trait ValidatesContacts
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => Str::lower(trim((string) $this->input('email'))),
            'phone' => Phone::normalize(trim((string) $this->input('phone'))),
        ]);
    }

    protected function emailRules(): array
    {
        return ['required', 'string', 'email', 'max:255'];
    }

    protected function phoneRules(): array
    {
        return ['required', 'string', 'regex:/^\+7\d{10}$/'];
    }

    public function messages(): array
    {
        return ['email.unique' => __('ecocity.email_taken')];
    }
}
