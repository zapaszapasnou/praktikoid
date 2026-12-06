<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesContacts;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    use ValidatesContacts;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->user());
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => [...$this->emailRules(), Rule::unique('users')->ignore($this->user())],
            'phone' => [...$this->phoneRules(), Rule::unique('users')->ignore($this->user())],
        ];
    }
}
