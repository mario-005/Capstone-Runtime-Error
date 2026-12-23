<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class PaymentService
{
    /**
     * Record one payment. The order status and its lock version stay untouched, because billing is separate from production.
     *
     * @param  array{amount: numeric, payment_method: string}  $data
     */
    public function recordPayment(Order $order, User $actor, array $data, string $requestKey): Payment
    {
        return DB::transaction(function () use ($order, $actor, $data, $requestKey): Payment {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $amount = round((float) $data['amount'], 2);

            $replayed = Payment::query()
                ->where('recorded_by', $actor->id)
                ->where('request_key', $requestKey)
                ->first();

            if ($replayed) {
                if ($replayed->order_id !== $order->id || $replayed->amount !== $amount || $replayed->payment_method !== $data['payment_method']) {
                    throw new ConflictHttpException('Idempotency-Key sudah dipakai untuk pembayaran yang berbeda.');
                }

                return $replayed;
            }

            if ($order->order_status === 'CANCELLED') {
                throw new ConflictHttpException('Pembayaran tidak dapat dicatat pada pesanan yang dibatalkan.');
            }

            if ($order->totalAmount() <= 0) {
                throw new UnprocessableEntityHttpException('Harga pesanan belum diisi, sehingga tagihan belum dapat dihitung.');
            }

            $remaining = $order->remainingAmount();

            if ($remaining <= 0) {
                throw new ConflictHttpException('Pesanan ini sudah lunas.');
            }

            if ($amount > $remaining) {
                throw new UnprocessableEntityHttpException(
                    'Nominal melebihi sisa tagihan Rp'.number_format($remaining, 0, ',', '.').'.',
                );
            }

            $payment = Payment::query()->create([
                'order_id' => $order->id,
                'amount' => $amount,
                'payment_method' => $data['payment_method'],
                'paid_at' => now(),
                'recorded_by' => $actor->id,
                'request_key' => $requestKey,
            ]);

            $order->payment_status = $amount >= $remaining ? 'PAID' : 'PARTIAL';
            $order->save();

            return $payment;
        });
    }
}
