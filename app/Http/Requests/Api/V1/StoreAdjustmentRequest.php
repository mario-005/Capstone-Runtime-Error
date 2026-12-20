<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ingredient_id' => ['required', 'string', Rule::exists('ingredients', 'id')->where('active', true)],
            'direction' => ['required', 'string', Rule::in(['IN', 'OUT', 'in', 'out'])],
            'source_quantity' => ['required', 'numeric', 'gt:0'],
            'source_unit_id' => ['required', 'string', Rule::exists('units', 'id')->where('active', true)],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('direction')) {
            $this->merge(['direction' => strtoupper(trim($this->string('direction')->toString()))]);
        }
    }
}
