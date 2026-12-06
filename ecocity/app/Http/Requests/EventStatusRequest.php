<?php

namespace App\Http\Requests;

use App\Enums\EventStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('changeStatus', $this->route('event'));
    }

    public function rules(): array
    {
        return [
            'to' => ['required', Rule::enum(EventStatus::class)],
            // причина обязательна только для отмены
            'reason' => ['exclude_unless:to,cancelled', 'required', 'string', 'min:10', 'max:500'],
        ];
    }
}
