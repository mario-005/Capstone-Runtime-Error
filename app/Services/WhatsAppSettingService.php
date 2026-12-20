<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class WhatsAppSettingService
{
    public const PHONE_KEY = 'whatsapp.phone';

    /**
     * The shop's WhatsApp number (62xxxxxxxxx). A value saved from the dashboard wins over WHATSAPP_PHONE.
     */
    public function phone(): string
    {
        return AppSetting::getValue(self::PHONE_KEY) ?: (string) config('services.whatsapp.phone');
    }

    public function updatePhone(User $actor, string $phone): string
    {
        return DB::transaction(function () use ($actor, $phone): string {
            $before = $this->phone();
            AppSetting::putValue(self::PHONE_KEY, $phone);

            AuditLog::query()->create([
                'actor_id' => $actor->id,
                'request_id' => (string) Str::uuid(),
                'action' => 'WHATSAPP_PHONE_UPDATED',
                'entity_type' => 'app_settings',
                'entity_id' => self::PHONE_KEY,
                'before_json' => ['phone' => $before],
                'after_json' => ['phone' => $phone],
                'created_at' => now(),
            ]);

            return $phone;
        });
    }

    /**
     * Number currently logged in on the GOWA gateway, or null when the gateway is unreachable or logged out.
     */
    public function gatewayPhone(): ?string
    {
        $gatewayUrl = rtrim((string) config('services.whatsapp.gateway_url'), '/');
        if ($gatewayUrl === '') {
            return null;
        }

        try {
            $response = Http::timeout(3)->acceptJson()->get($gatewayUrl.'/app/status');
            $jid = (string) $response->json('results.jid', '');
        } catch (Throwable) {
            return null;
        }

        return $response->successful() && $response->json('results.is_logged_in') && $jid !== ''
            ? explode(':', (string) strstr($jid, '@', true) ?: $jid)[0]
            : null;
    }
}
