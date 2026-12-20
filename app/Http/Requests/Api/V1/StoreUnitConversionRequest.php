<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Unit;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreUnitConversionRequest extends FormRequest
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
            'ingredient_id' => ['nullable', 'string', Rule::exists('ingredients', 'id')->where('active', true)],
            'from_unit_id' => ['required', 'string', Rule::exists('units', 'id')->where('active', true)],
            'to_unit_id' => [
                'required',
                'string',
                'different:from_unit_id',
                Rule::exists('units', 'id')->where('active', true),
            ],
            'factor' => ['required', 'numeric', 'gt:0'],
            'source_note' => ['required', 'string', 'max:255'],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $fromUnit = Unit::query()->find($this->string('from_unit_id')->toString());
            $toUnit = Unit::query()->find($this->string('to_unit_id')->toString());

            if (! $fromUnit || ! $toUnit) {
                return;
            }

            $ingredientId = $this->filled('ingredient_id') ? $this->string('ingredient_id')->toString() : null;

            // BR-07: cross-dimension requires ingredient_id
            if ($fromUnit->dimension !== $toUnit->dimension && $ingredientId === null) {
                $validator->errors()->add('ingredient_id', 'Konversi lintas dimensi wajib menyertakan bahan baku spesifik.');
            }

            // Uniqueness check
            $query = DB::table('unit_conversions')
                ->where('from_unit_id', $fromUnit->id)
                ->where('to_unit_id', $toUnit->id);

            if ($ingredientId !== null) {
                $query->where('ingredient_id', $ingredientId);
            } else {
                $query->whereNull('ingredient_id');
            }

            if ($query->exists()) {
                $validator->errors()->add('from_unit_id', 'Konversi untuk pasangan satuan dan bahan ini sudah terdaftar.');
            }
        }];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('source_note')) {
            $this->merge(['source_note' => trim($this->string('source_note')->toString())]);
        }
    }
}
