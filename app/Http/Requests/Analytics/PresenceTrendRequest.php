<?php

namespace App\Http\Requests\Analytics;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PresenceTrendRequest extends FormRequest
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
            'direction' => ['nullable', Rule::in(['all', 'up', 'down', 'gone', 'new'])],
            'min_sources' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'common' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Only sources with prices on every date are compared unless the visitor turns it off.
     */
    public function commonOnly(): bool
    {
        return $this->has('common') ? $this->boolean('common') : true;
    }

    /**
     * @return 'all'|'up'|'down'|'gone'|'new'
     */
    public function direction(): string
    {
        /** @var 'all'|'up'|'down'|'gone'|'new' */
        return $this->validated('direction') ?? 'all';
    }
}
