<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\WhatsAppWebhookEvent;
use App\RoleCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WhatsAppSettingApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.whatsapp.webhook_secret' => 'test-secret',
            'services.whatsapp.phone' => '628124885151',
            'services.whatsapp.device_id' => null,
            'services.whatsapp.gateway_url' => 'http://gateway.test',
        ]);
        Http::fake(['gateway.test/app/status' => Http::response(['results' => ['is_logged_in' => true, 'jid' => '6281299990000:5@s.whatsapp.net']])]);
    }

    public function test_show_falls_back_to_env_phone_and_reports_gateway_phone(): void
    {
        $this->actingAs($this->userWithRole(RoleCode::OrderClerk))
            ->getJson('/api/v1/settings/whatsapp')
            ->assertOk()
            ->assertJsonPath('data.phone', '628124885151')
            ->assertJsonPath('data.gateway_phone', '6281299990000')
            ->assertJsonPath('data.gateway_matches', false);
    }

    public function test_owner_admin_updates_phone_with_normalization_and_audit_log(): void
    {
        $admin = $this->userWithRole(RoleCode::OwnerAdmin);

        $this->actingAs($admin)
            ->putJson('/api/v1/settings/whatsapp', ['phone' => '0812-9999 0000'])
            ->assertOk()
            ->assertJsonPath('data.phone', '6281299990000')
            ->assertJsonPath('data.gateway_matches', true);

        $this->assertDatabaseHas('app_settings', ['key' => 'whatsapp.phone', 'value' => '6281299990000']);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $admin->id, 'action' => 'WHATSAPP_PHONE_UPDATED', 'entity_id' => 'whatsapp.phone']);
    }

    public function test_non_admin_cannot_update_phone(): void
    {
        $this->actingAs($this->userWithRole(RoleCode::OrderClerk))
            ->putJson('/api/v1/settings/whatsapp', ['phone' => '081299990000'])
            ->assertForbidden();

        $this->assertDatabaseCount('app_settings', 0);
    }

    public function test_invalid_phone_is_rejected(): void
    {
        $admin = $this->userWithRole(RoleCode::OwnerAdmin);

        foreach (['', '12345', '0000000000', 'abc'] as $phone) {
            $this->actingAs($admin)
                ->putJson('/api/v1/settings/whatsapp', ['phone' => $phone])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('phone');
        }
    }

    public function test_webhook_follows_phone_changed_from_dashboard(): void
    {
        $this->sendWebhook('6281299990000@s.whatsapp.net', 'msg-before')->assertOk()->assertJsonPath('status', 'IGNORED');
        $this->assertDatabaseCount('whatsapp_webhook_events', 0);

        $this->actingAs($this->userWithRole(RoleCode::OwnerAdmin))
            ->putJson('/api/v1/settings/whatsapp', ['phone' => '6281299990000'])
            ->assertOk();

        $this->sendWebhook('6281299990000:7@s.whatsapp.net', 'msg-after')->assertOk();
        $this->assertSame(1, WhatsAppWebhookEvent::query()->where('external_message_id', 'msg-after')->count());

        $this->sendWebhook('628124885151@s.whatsapp.net', 'msg-old-number')->assertOk()->assertJsonPath('status', 'IGNORED');
        $this->assertDatabaseMissing('whatsapp_webhook_events', ['external_message_id' => 'msg-old-number']);
    }

    private function sendWebhook(string $deviceId, string $messageId): TestResponse
    {
        $payload = json_encode([
            'event' => 'message',
            'device_id' => $deviceId,
            'payload' => ['id' => $messageId, 'from' => '628111111111@s.whatsapp.net', 'chat_id' => '628111111111@s.whatsapp.net', 'is_from_me' => false, 'body' => 'halo'],
        ]);

        return $this->call('POST', '/api/v1/integrations/whatsapp/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $payload, 'test-secret'),
        ], $payload);
    }

    private function userWithRole(RoleCode $roleCode): User
    {
        $user = User::factory()->create();
        $role = Role::query()->firstOrCreate(['code' => $roleCode], ['name' => $roleCode->value]);
        $user->roles()->attach($role);

        return $user;
    }
}
