<?php

namespace App\Http\Requests\Analytics;

use App\Enums\DrugMatchDecisionType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDrugMatchDecisionRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(DrugMatchDecisionType::class)],
            'position_a' => ['required', 'string', 'max:255'],
            'position_b' => ['required', 'string', 'max:255', 'different:position_a'],
        ];
    }

    public function type(): DrugMatchDecisionType
    {
        return DrugMatchDecisionType::from((string) $this->validated('type'));
    }
}
