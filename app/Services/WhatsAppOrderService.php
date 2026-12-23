<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use App\Models\WhatsAppWebhookEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Throwable;

class WhatsAppOrderService
{
    public function __construct(
        public OrderService $orders,
        public ProductionService $productions,
        public WhatsAppSettingService $settings,
    ) {}

    /**
     * @param  array{id: string, from: string, chat_id: string, is_from_me: bool, body?: ?string}  $message
     * @return array{status: string, order_id: ?string, error: ?string}
     */
    public function receive(array $message, ?string $deviceId = null): array
    {
        $shouldReply = false;
        $replyText = null;
        $eventId = null;

        $result = DB::transaction(function () use ($message, &$shouldReply, &$replyText, &$eventId): array {
            $key = [
                'device_id_hash' => hash('sha256', $this->settings->phone()),
                'external_message_id' => $message['id'],
            ];
            WhatsAppWebhookEvent::query()->firstOrCreate($key, [
                'sender_jid_hash' => hash('sha256', $message['from']),
                'event_type' => 'message',
                'status' => 'RECEIVED',
                'received_at' => now(),
            ]);
            $event = WhatsAppWebhookEvent::query()->where($key)->lockForUpdate()->firstOrFail();
            $eventId = $event->id;

            if ($event->status === 'RECEIVED') {
                $body = trim($message['body'] ?? '');
                $event->status = 'IGNORED';
                if (preg_match('/^pesan\b\s*:?\s*/iu', $body, $prefix)) {
                    $shouldReply = true;
                    try {
                        $order = DB::transaction(function () use ($message, $event, $prefix, $body): Order {
                            $items = $this->parseItems(substr($body, strlen($prefix[0])));
                            $actor = User::query()->where('email', config('services.whatsapp.actor_email'))->first();
                            abort_unless($actor, 503, 'Petugas pesanan WhatsApp belum dikonfigurasi.');

                            $senderNumber = explode(':', (string) strstr($message['from'], '@', true))[0];
                            $order = $this->orders->createDraftOrder($actor, [
                                'order_type' => 'DIRECT',
                                'customer_name' => 'WhatsApp '.$senderNumber,
                                'target_at' => now()->addMinutes(30)->toISOString(),
                                'payment_status' => 'UNPAID',
                                'notes' => 'Pesanan WhatsApp. Jadwal, harga, dan pembayaran perlu dikonfirmasi petugas.',
                                'items' => $items,
                            ]);

                            $order = $this->orders->confirmOrder($order, $actor, $order->lock_version, allowShortage: false);
                            $this->productions->startProduction($order, $actor, $order->lock_version);

                            $order->refresh()->load(['production', 'items.requirements']);

                            /** @var array<string, array{quantity: float, unit_id: string}> $usageByIngredient */
                            $usageByIngredient = [];
                            foreach ($order->items as $orderItem) {
                                foreach ($orderItem->requirements as $requirement) {
                                    if (! isset($usageByIngredient[$requirement->ingredient_id])) {
                                        $usageByIngredient[$requirement->ingredient_id] = [
                                            'quantity' => 0.0,
                                            'unit_id' => $requirement->base_unit_id,
                                        ];
                                    }
                                    $usageByIngredient[$requirement->ingredient_id]['quantity'] += (float) $requirement->rounded_quantity;
                                }
                            }

                            foreach ($usageByIngredient as $ingredientId => $usage) {
                                $this->productions->recordUsage(
                                    order: $order,
                                    actor: $actor,
                                    data: [
                                        'ingredient_id' => $ingredientId,
                                        'source_quantity' => $usage['quantity'],
                                        'source_unit_id' => $usage['unit_id'],
                                        'reason' => "Pemakaian otomatis pesanan WhatsApp {$order->order_number}",
                                    ],
                                    lockVersion: $order->lock_version,
                                    idempotencyKey: "whatsapp:{$event->id}:{$ingredientId}",
                                );
                            }

                            $event->matched_menu_id = count($items) === 1 ? $items[0]['menu_id'] : null;
                            $event->order_id = $order->id;
                            $event->status = 'PROCESSED';

                            return $order;
                        });

                        $itemSummary = $order->items
                            ->map(fn ($item): string => "{$item->menu_name_snapshot} x".(int) $item->quantity)
                            ->implode(', ');
                        $replyText = "Pesanan diterima! No. Pesanan: {$order->order_number} ({$itemSummary}). Status: Sedang diproses dapur.";
                    } catch (ValidationException $exception) {
                        $event->status = 'REJECTED';
                        $event->last_error_code = 'INVALID_ORDER';
                        $replyText = 'Maaf, format pesanan atau nama menu tidak valid. Contoh: Pesan Nasi Ayam Bakar 2';
                    } catch (UnprocessableEntityHttpException|ConflictHttpException $exception) {
                        $event->status = 'REJECTED';
                        $event->last_error_code = 'INSUFFICIENT_STOCK';
                        $replyText = 'Maaf, pesanan tidak dapat diproses karena stok bahan baku saat ini tidak mencukupi.';
                    }
                }
                $event->processed_at = now();
                $event->attempt_count = 1;
                $event->save();
            }

            return ['status' => $event->status, 'order_id' => $event->order_id, 'error' => $event->last_error_code];
        }, 3);

        if ($shouldReply && $replyText !== null && $eventId !== null) {
            $this->sendGatewayReply($eventId, $message['chat_id'], $replyText, $deviceId);
        }

        return $result;
    }

    private function sendGatewayReply(string $eventId, string $chatId, string $replyText, ?string $deviceId): void
    {
        $gatewayUrl = rtrim((string) config('services.whatsapp.gateway_url'), '/');
        if ($gatewayUrl === '') {
            return;
        }

        $targetDeviceId = trim((string) ($deviceId ?: config('services.whatsapp.device_id') ?: $this->settings->phone().'@s.whatsapp.net'));

        try {
            $request = Http::timeout(3)->acceptJson();
            if ($targetDeviceId !== '') {
                $request = $request->withHeaders(['X-Device-Id' => $targetDeviceId]);
            }

            $response = $request->post("{$gatewayUrl}/send/message", [
                'phone' => $chatId,
                'message' => $replyText,
            ]);

            if ($response->successful()) {
                WhatsAppWebhookEvent::query()->whereKey($eventId)->update([
                    'replied_at' => now(),
                ]);
            } else {
                Log::warning('GOWA reply request failed', [
                    'event_id' => $eventId,
                    'status' => $response->status(),
                ]);
            }
        } catch (Throwable $exception) {
            Log::warning('GOWA reply request threw exception', [
                'event_id' => $eventId,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Exact menu names/codes and explicit quantities only.
     *
     * @return array<int, array{menu_id: string, quantity: int}>
     */
    private function parseItems(string $body): array
    {
        $lines = preg_split('/[\r\n;]+/u', trim($body), -1, PREG_SPLIT_NO_EMPTY);
        if (! $lines || count($lines) > 20) {
            throw ValidationException::withMessages(['message' => 'Format pesanan tidak valid.']);
        }

        $menus = Menu::query()->where('active', true)->get();
        $items = [];
        foreach ($lines as $line) {
            $trimmedLine = trim($line);
            if (preg_match('/^(.+?)\s+(?:x\s*)?([1-9][0-9]{0,2})(?:\s+porsi)?$/iu', $trimmedLine, $parts)) {
                $rawName = trim($parts[1]);
                $parsedQuantity = (int) $parts[2];
            } elseif (preg_match('/^([1-9][0-9]{0,2})(?:\s*x\s*|\s+(?:porsi\s+)?)(.+?)$/iu', $trimmedLine, $parts)) {
                $parsedQuantity = (int) $parts[1];
                $rawName = trim($parts[2]);
            } else {
                throw ValidationException::withMessages(['message' => 'Jumlah pesanan harus ditulis.']);
            }

            $name = mb_strtolower($rawName);
            $matches = $menus->filter(fn (Menu $menu): bool => mb_strtolower($menu->code) === $name || mb_strtolower($menu->name) === $name);
            if ($matches->count() !== 1) {
                throw ValidationException::withMessages(['message' => 'Menu tidak ditemukan atau ambigu.']);
            }
            $menu = $matches->first();
            $quantity = ($items[$menu->id]['quantity'] ?? 0) + $parsedQuantity;
            if ($quantity > 999) {
                throw ValidationException::withMessages(['message' => 'Jumlah terlalu besar.']);
            }
            $items[$menu->id] = ['menu_id' => $menu->id, 'quantity' => $quantity];
        }

        return array_values($items);
    }
}
