<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Ingredient;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIngredientRequest extends FormRequest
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
        /** @var Ingredient $ingredient */
        $ingredient = $this->route('ingredient');

        return [
            'name' => ['sometimes', 'string', 'max:120', Rule::unique('ingredients', 'name')->ignore($ingredient->id)],
            'purchase_unit_id' => ['nullable', 'string', Rule::exists('units', 'id')->where('active', true)],
            'purchase_pack_quantity' => [
                'nullable',
                Rule::requiredIf((bool) $this->filled('purchase_unit_id')),
                'numeric',
                'gt:0',
            ],
            'active' => ['sometimes', 'boolean'],
            'physical_quantity' => ['sometimes', 'numeric', 'min:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            $this->merge(['name' => trim($this->string('name')->toString())]);
        }
    }
}
