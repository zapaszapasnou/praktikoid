<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UserFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', User::class);
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'team' => ['nullable', 'in:with,without'],
            'state' => ['nullable', 'in:active,blocked'],
            'sort' => ['nullable', 'in:name,created_at'],
            'dir' => ['nullable', 'in:asc,desc'],
        ];
    }
}
