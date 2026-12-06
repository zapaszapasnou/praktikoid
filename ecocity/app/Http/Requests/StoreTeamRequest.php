<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesTeam;
use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;

class StoreTeamRequest extends FormRequest
{
    use ValidatesTeam;

    public function authorize(): bool
    {
        return $this->user()->can('create', Team::class);
    }

    public function rules(): array
    {
        return $this->teamRules();
    }
}
