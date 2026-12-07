<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExcludeRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('exclude', $this->route('registration'));
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:400']];
    }
}
