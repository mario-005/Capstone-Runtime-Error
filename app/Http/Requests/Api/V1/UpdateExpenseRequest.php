<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExpenseRequest extends FormRequest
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
        $today = now(config('app.business_timezone'))->toDateString();

        return [
            'lock_version' => ['required', 'integer', 'min:0'],
            'expense_date' => ['required', 'date_format:Y-m-d', "before_or_equal:{$today}"],
            'category' => ['required', 'string', Rule::in(['INGREDIENT', 'VEHICLE', 'OTHER'])],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999999999'],
            'description' => ['required', 'string', 'max:255'],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'expense_date.before_or_equal' => 'Tanggal pengeluaran tidak boleh melewati hari ini.',
            'amount.required' => 'Nominal pengeluaran wajib diisi.',
            'amount.gt' => 'Nominal pengeluaran harus lebih dari nol.',
            'description.required' => 'Keterangan pengeluaran wajib diisi.',
            'reason.required' => 'Alasan koreksi wajib diisi.',
        ];
    }
}
