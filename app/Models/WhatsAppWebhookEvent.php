<?php

namespace App\Models;

use Database\Factories\WhatsAppWebhookEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'device_id_hash',
    'external_message_id',
    'sender_jid_hash',
    'event_type',
    'matched_menu_id',
    'order_id',
    'status',
    'attempt_count',
    'last_error_code',
    'received_at',
    'processed_at',
    'replied_at',
])]
class WhatsAppWebhookEvent extends Model
{
    /** @use HasFactory<WhatsAppWebhookEventFactory> */
    use HasFactory, HasUuids;

    protected $table = 'whatsapp_webhook_events';

    /**
     * @return BelongsTo<Menu, $this>
     */
    public function matchedMenu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'matched_menu_id');
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempt_count' => 'integer',
            'received_at' => 'datetime',
            'processed_at' => 'datetime',
            'replied_at' => 'datetime',
        ];
    }
}
