<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ExpenseService
{
    private const array FIELDS = ['expense_date', 'category', 'amount', 'description'];

    /**
     * @param  array{expense_date: string, category: string, amount: numeric, description: string}  $data
     */
    public function record(User $actor, array $data, string $requestKey): Expense
    {
        $expense = Expense::query()->createOrFirst(
            ['recorded_by' => $actor->id, 'request_key' => $requestKey],
            [...$data, 'lock_version' => 0],
        );

        if (! $expense->wasRecentlyCreated && $expense->fill($data)->isDirty(self::FIELDS)) {
            throw new ConflictHttpException('Idempotency-Key sudah dipakai untuk pengeluaran yang berbeda.');
        }

        return $expense;
    }

    /**
     * Correct a saved expense and keep the previous values in the audit log.
     *
     * @param  array{expense_date: string, category: string, amount: numeric, description: string}  $data
     */
    public function correct(Expense $expense, User $actor, array $data, int $lockVersion, string $reason): Expense
    {
        return DB::transaction(function () use ($expense, $actor, $data, $lockVersion, $reason): Expense {
            $expense = Expense::query()->lockForUpdate()->findOrFail($expense->id);

            if ($expense->lock_version !== $lockVersion) {
                throw new ConflictHttpException('Data pengeluaran sudah berubah. Silakan muat ulang data.');
            }

            $before = $expense->only(self::FIELDS);
            $expense->fill($data);

            if (! $expense->isDirty(self::FIELDS)) {
                throw new ConflictHttpException('Tidak ada nilai yang berubah.');
            }

            $expense->lock_version += 1;
            $expense->save();

            AuditLog::query()->create([
                'actor_id' => $actor->id,
                'request_id' => (string) Str::uuid(),
                'action' => 'EXPENSE_CORRECTION',
                'entity_type' => 'expenses',
                'entity_id' => $expense->id,
                'before_json' => $before,
                'after_json' => [...$expense->only(self::FIELDS), 'reason' => $reason],
                'created_at' => now(),
            ]);

            return $expense;
        });
    }
}
