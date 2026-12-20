<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUsageRequest extends FormRequest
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
            'lock_version' => ['required', 'integer', 'min:0'],
            'ingredient_id' => ['required', 'string', Rule::exists('ingredients', 'id')->where('active', true)],
            'source_quantity' => ['required', 'numeric', 'gt:0'],
            'source_unit_id' => ['required', 'string', Rule::exists('units', 'id')->where('active', true)],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
