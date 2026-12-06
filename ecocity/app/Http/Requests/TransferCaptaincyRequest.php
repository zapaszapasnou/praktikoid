<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransferCaptaincyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('team'));
    }

    public function rules(): array
    {
        return [
            'member_id' => ['required', 'integer'],
            'current_password' => ['required', 'current_password'],
        ];
    }
}
