<?php

namespace App\Http\Requests\Analytics;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierAssortmentRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'pharmacy' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:100'],
            'change' => ['nullable', Rule::in(['all', 'changed', 'new', 'gone', 'price', 'same', 'own'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return 'all'|'changed'|'new'|'gone'|'price'|'same'|'own'
     */
    public function change(): string
    {
        /** @var 'all'|'changed'|'new'|'gone'|'price'|'same'|'own' */
        return $this->validated('change') ?? 'all';
    }
}
