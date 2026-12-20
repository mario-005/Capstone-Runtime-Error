<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUnitRequest extends FormRequest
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
            'code' => ['required', 'string', 'regex:/^[A-Z]{1,3}[0-9]{0,3}$/', Rule::unique('units', 'code')],
            'name' => ['required', 'string', 'max:120', Rule::unique('units', 'name')],
            'dimension' => ['required', 'string', Rule::in(['MASS', 'VOLUME', 'COUNT', 'LENGTH', 'OTHER'])],
            'decimal_places' => ['sometimes', 'integer', 'between:0,6'],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => 'Kode maksimal 3 huruf diikuti 3 angka, misalnya KG atau UNT001.',
            'code.unique' => 'Kode satuan sudah tersedia. Pilih satuan tersebut pada form Tambah Bahan Baku.',
            'name.unique' => 'Nama satuan sudah tersedia. Tidak perlu menambahkannya lagi.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => strtoupper(trim($this->string('code')->toString())),
            'name' => trim($this->string('name')->toString()),
            'dimension' => strtoupper(trim($this->string('dimension')->toString())),
        ]);
    }
}
