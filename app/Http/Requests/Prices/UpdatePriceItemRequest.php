<?php

namespace App\Http\Requests\Prices;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class UpdatePriceItemRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Two letters in a row as on import; a longer number would not fit the pack size.
            'raw_name' => ['required', 'string', 'max:500', 'regex:/\p{L}{2}/u', 'not_regex:/\d{10}/'],
            'price' => ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999.99'],
        ];
    }

    /**
     * A price is typed as the page shows it: «1 250,50». The name is kept on one line, as on import.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('price'))) {
            $this->merge(['price' => str_replace(',', '.', (string) preg_replace('/\s+/u', '', $this->input('price')))]);
        }

        if (is_string($this->input('raw_name'))) {
            $this->merge(['raw_name' => Str::squish($this->input('raw_name'))]);
        }
    }
}
