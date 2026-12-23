<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StorePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use App\RoleCode;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class PaymentController extends Controller
{
    public function __construct(
        public PaymentService $paymentService,
    ) {}

    public function store(StorePaymentRequest $request, Order $order): JsonResponse
    {
        if (! $request->user()->hasAnyRole([RoleCode::OrderClerk, RoleCode::OwnerAdmin])) {
            throw new AccessDeniedHttpException('Hanya kasir atau owner yang dapat mencatat pembayaran.');
        }

        $idempotencyKey = trim((string) $request->header('Idempotency-Key'));
        if ($idempotencyKey === '' || strlen($idempotencyKey) > 100) {
            throw new BadRequestHttpException('Header Idempotency-Key wajib diisi (maksimal 100 karakter) agar pembayaran tidak tercatat ganda.');
        }

        $payment = $this->paymentService->recordPayment($order, $request->user(), $request->validated(), $idempotencyKey);

        return (new PaymentResource($payment))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
