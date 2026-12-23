<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRecipeVersionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'recipe_type' => ['required', 'string', Rule::in(['PER_PORTION', 'PER_BATCH'])],
            'yield_quantity' => ['required', 'numeric', 'gt:0'],
            'yield_unit_id' => ['required', 'string', Rule::exists('units', 'id')->where('active', true)],
            'items' => ['required', 'array', 'min:1'],
            'items.*.ingredient_id' => [
                'required',
                'string',
                'distinct',
                Rule::exists('ingredients', 'id')->where('active', true),
            ],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_id' => ['required', 'string', Rule::exists('units', 'id')->where('active', true)],
        ];
    }
}
