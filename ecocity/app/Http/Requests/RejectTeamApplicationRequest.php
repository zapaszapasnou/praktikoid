<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectTeamApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('review', $this->route('application'));
    }

    public function rules(): array
    {
        return ['comment' => ['nullable', 'string', 'max:500']];
    }
}
