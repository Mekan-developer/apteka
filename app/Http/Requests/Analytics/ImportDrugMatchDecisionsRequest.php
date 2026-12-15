<?php

namespace App\Http\Requests\Analytics;

use App\Enums\DrugMatchDecisionType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

class ImportDrugMatchDecisionsRequest extends FormRequest
{
    /**
     * @var list<array{type: string, a: string, b: string}>
     */
    private array $decisions = [];

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:json,txt', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['file' => __('validation.attributes.decisions_file')];
    }

    /**
     * The file is the journal exported from this page: {"decisions": [{"type": "merge", "a": "…", "b": "…"}]}.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $file = $this->file('file');

            if ($validator->errors()->isNotEmpty() || ! $file instanceof UploadedFile) {
                return;
            }

            $json = json_decode((string) file_get_contents($file->getRealPath()), true);
            $decisions = is_array($json) ? ($json['decisions'] ?? null) : null;

            if (! is_array($decisions) || ! array_is_list($decisions) || ! array_all($decisions, fn (mixed $decision): bool => is_array($decision)
                && DrugMatchDecisionType::tryFrom((string) ($decision['type'] ?? '')) !== null
                && is_string($decision['a'] ?? null) && $decision['a'] !== '' && mb_strlen($decision['a']) <= 255
                && is_string($decision['b'] ?? null) && $decision['b'] !== '' && mb_strlen($decision['b']) <= 255
                && $decision['a'] !== $decision['b'])) {
                $validator->errors()->add('file', __('validation.custom.file.decisions'));

                return;
            }

            $this->decisions = array_map(fn (array $decision): array => [
                'type' => (string) $decision['type'],
                'a' => (string) $decision['a'],
                'b' => (string) $decision['b'],
            ], $decisions);
        }];
    }

    /**
     * @return list<array{type: string, a: string, b: string}>
     */
    public function decisions(): array
    {
        return $this->decisions;
    }
}
