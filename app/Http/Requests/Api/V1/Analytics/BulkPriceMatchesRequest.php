<?php

namespace App\Http\Requests\Api\V1\Analytics;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BulkPriceMatchesRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * A long list is sent in parts of at most prices.analytics.bulk_max_names lines.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:'.config('prices.analytics.bulk_max_names')],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.choice' => ['nullable', 'string', 'max:255'],
            'include_own' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return list<array{name: string, choice: string|null}>
     */
    public function lines(): array
    {
        /** @var list<array{name: string, choice?: string|null}> $items */
        $items = $this->validated('items');

        return array_map(fn (array $item): array => ['name' => trim($item['name']), 'choice' => $item['choice'] ?? null], $items);
    }
}
