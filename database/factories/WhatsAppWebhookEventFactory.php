<?php

namespace Database\Factories;

use App\Models\WhatsAppWebhookEvent;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WhatsAppWebhookEvent>
 */
class WhatsAppWebhookEventFactory extends Factory
{
    protected $model = WhatsAppWebhookEvent::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'device_id_hash' => hash('sha256', Str::random(10)),
            'external_message_id' => 'WAMID-'.fake()->unique()->numerify('#####'),
            'sender_jid_hash' => hash('sha256', fake()->e164PhoneNumber()),
            'event_type' => 'message',
            'matched_menu_id' => null,
            'order_id' => null,
            'status' => 'RECEIVED',
            'attempt_count' => 0,
            'last_error_code' => null,
            'received_at' => now(),
            'processed_at' => null,
            'replied_at' => null,
        ];
    }
}
