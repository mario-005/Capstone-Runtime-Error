<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CashFlowRequest;
use App\Http\Requests\Api\V1\StoreExpenseRequest;
use App\Http\Requests\Api\V1\UpdateExpenseRequest;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use App\Models\User;
use App\RoleCode;
use App\Services\ExpenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class ExpenseController extends Controller
{
    public function __construct(
        public ExpenseService $expenseService,
    ) {}

    public function index(CashFlowRequest $request): AnonymousResourceCollection
    {
        $this->ensureOwner($request->user());

        $expenses = Expense::query()
            ->with(['recorder', 'corrections.actor'])
            ->whereBetween('expense_date', [$request->string('from')->toString(), $request->string('to')->toString()])
            ->orderByDesc('expense_date')
            ->orderByDesc('created_at')
            ->paginate(min(max($request->integer('per_page', 50), 1), 100));

        return ExpenseResource::collection($expenses);
    }

    public function store(StoreExpenseRequest $request): JsonResponse
    {
        $this->ensureOwner($request->user());

        $idempotencyKey = trim((string) $request->header('Idempotency-Key'));
        if ($idempotencyKey === '' || strlen($idempotencyKey) > 100) {
            throw new BadRequestHttpException('Header Idempotency-Key wajib diisi (maksimal 100 karakter) agar pengeluaran tidak tercatat ganda.');
        }

        $expense = $this->expenseService->record($request->user(), $request->validated(), $idempotencyKey);

        return (new ExpenseResource($expense))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateExpenseRequest $request, Expense $expense): ExpenseResource
    {
        $this->ensureOwner($request->user());

        return new ExpenseResource($this->expenseService->correct(
            expense: $expense,
            actor: $request->user(),
            data: $request->safe(['expense_date', 'category', 'amount', 'description']),
            lockVersion: $request->integer('lock_version'),
            reason: $request->string('reason')->toString(),
        ));
    }

    private function ensureOwner(User $user): void
    {
        if (! $user->hasRole(RoleCode::OwnerAdmin)) {
            throw new AccessDeniedHttpException('Hanya pengelola yang dapat mengakses pengeluaran.');
        }
    }
}
