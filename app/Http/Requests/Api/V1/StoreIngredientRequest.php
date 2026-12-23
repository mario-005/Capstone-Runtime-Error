<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIngredientRequest extends FormRequest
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
            'code' => ['nullable', 'string', 'regex:/^[A-Z]{1,3}[0-9]{0,3}$/', Rule::unique('ingredients', 'code')],
            'name' => ['required', 'string', 'max:120', Rule::unique('ingredients', 'name')],
            'base_unit_id' => ['required', 'string', Rule::exists('units', 'id')->where('active', true)],
            'purchase_unit_id' => ['nullable', 'string', Rule::exists('units', 'id')->where('active', true)],
            'purchase_pack_quantity' => [
                'nullable',
                Rule::requiredIf((bool) $this->filled('purchase_unit_id')),
                'numeric',
                'gt:0',
            ],
            'active' => ['sometimes', 'boolean'],
            'initial_quantity' => ['sometimes', 'numeric', 'min:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('code')) {
            $this->offsetUnset('code');
        } else {
            $this->merge(['code' => strtoupper(trim($this->string('code')->toString()))]);
        }
        $this->merge([
            'name' => trim($this->string('name')->toString()),
        ]);
    }
}
