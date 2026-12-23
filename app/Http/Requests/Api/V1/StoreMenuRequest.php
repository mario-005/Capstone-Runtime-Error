<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreMenuRequest extends FormRequest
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
            'code' => ['nullable', 'string', 'regex:/^[A-Z]{1,3}[0-9]{0,3}$/', Rule::unique('menus', 'code')],
            'name' => ['required', 'string', 'max:120'],
            'price' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! $this->boolean('active', true) || ! $this->filled('name')) {
                return;
            }

            $exists = DB::table('menus')
                ->where('active', true)
                ->whereRaw('lower(trim(name)) = lower(trim(?))', [$this->string('name')->toString()])
                ->exists();

            if ($exists) {
                $validator->errors()->add('name', 'Nama menu aktif sudah digunakan.');
            }
        }];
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
