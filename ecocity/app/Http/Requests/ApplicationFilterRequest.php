<?php

namespace App\Http\Requests;

use App\Models\VolunteerApplication;
use Illuminate\Foundation\Http\FormRequest;

class ApplicationFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', VolunteerApplication::class);
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', 'in:pending,approved,rejected'],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }
}
