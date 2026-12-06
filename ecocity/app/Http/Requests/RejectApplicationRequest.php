<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('review', $this->route('application'));
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:10', 'max:1000']];
    }

    /** Чтобы на списке заявок показать ошибку у нужной формы. */
    protected function prepareForValidation(): void
    {
        $this->merge(['application_id' => $this->route('application')->id]);
    }
}
