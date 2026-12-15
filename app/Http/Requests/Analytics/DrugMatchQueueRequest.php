<?php

namespace App\Http\Requests\Analytics;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DrugMatchQueueRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'min_score' => ['nullable', 'integer', 'min:50', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function minScore(): int
    {
        return $this->filled('min_score') ? $this->integer('min_score') : (int) config('prices.analytics.review_min_score');
    }
}
