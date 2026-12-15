<?php

namespace App\Http\Requests\Analytics;

use App\Services\Analytics\MarketFilters;
use App\Services\Analytics\MarketMode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MarketRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'mode' => ['nullable', Rule::enum(MarketMode::class)],
            'from' => ['nullable', 'integer', 'min:1'],
            'to' => ['nullable', 'integer', 'min:1'],
            'metric' => ['nullable', Rule::in(['min', 'med', 'avg', 'max'])],
            'sort' => ['nullable', Rule::in(['auto', 'pct', 'abs', 'sources', 'share', 'name'])],
            'min_sources' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'common' => ['nullable', 'boolean'],
            'paired' => ['nullable', 'boolean'],
            'own' => ['nullable', Rule::in(['all', 'yes', 'no'])],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function filters(): MarketFilters
    {
        /** @var 'min'|'med'|'avg'|'max' $metric */
        $metric = $this->validated('metric') ?? 'min';
        /** @var 'auto'|'pct'|'abs'|'sources'|'share'|'name' $sort */
        $sort = $this->validated('sort') ?? 'auto';
        /** @var 'all'|'yes'|'no' $own */
        $own = $this->validated('own') ?? 'all';

        return new MarketFilters(
            mode: MarketMode::tryFrom((string) $this->validated('mode')) ?? MarketMode::Gone,
            fromUploadId: $this->filled('from') ? $this->integer('from') : null,
            toUploadId: $this->filled('to') ? $this->integer('to') : null,
            metric: $metric,
            sort: $sort,
            minSources: max(1, $this->integer('min_sources', 1)),
            commonOnly: $this->boolean('common'),
            paired: $this->boolean('paired'),
            own: $own,
            query: trim((string) $this->validated('q')),
        );
    }
}
