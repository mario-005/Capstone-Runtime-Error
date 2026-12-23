<?php

namespace App\Http\Resources;

use App\Models\AuditLog;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Expense
 */
class ExpenseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'expense_date' => $this->expense_date,
            'category' => $this->category,
            'amount' => $this->amount,
            'description' => $this->description,
            'recorded_by_name' => $this->recorder?->name,
            'lock_version' => $this->lock_version,
            'created_at' => $this->created_at?->toISOString(),
            'corrections' => $this->corrections->map(fn (AuditLog $log): array => [
                'corrected_at' => $log->created_at?->toISOString(),
                'corrected_by_name' => $log->actor?->name,
                'before' => $log->before_json,
                'after' => $log->after_json,
            ])->all(),
        ];
    }
}
