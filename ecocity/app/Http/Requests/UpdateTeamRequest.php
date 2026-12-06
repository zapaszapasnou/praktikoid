<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesTeam;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTeamRequest extends FormRequest
{
    use ValidatesTeam;

    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('team'));
    }

    public function rules(): array
    {
        return $this->teamRules($this->route('team'));
    }
}
