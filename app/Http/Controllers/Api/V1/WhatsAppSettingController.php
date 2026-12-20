<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateWhatsAppSettingRequest;
use App\RoleCode;
use App\Services\WhatsAppSettingService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class WhatsAppSettingController extends Controller
{
    public function __construct(public WhatsAppSettingService $settings) {}

    public function show(): JsonResponse
    {
        return response()->json(['data' => $this->payload($this->settings->phone())]);
    }

    public function update(UpdateWhatsAppSettingRequest $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->hasAnyRole([RoleCode::OwnerAdmin])) {
            throw new AccessDeniedHttpException('Hanya pemilik/admin yang dapat mengganti nomor WhatsApp.');
        }

        $phone = $this->settings->updatePhone($user, $request->validated('phone'));

        return response()->json(['data' => $this->payload($phone)]);
    }

    /**
     * @return array{phone: string, gateway_phone: ?string, gateway_matches: bool}
     */
    private function payload(string $phone): array
    {
        $gatewayPhone = $this->settings->gatewayPhone();

        return [
            'phone' => $phone,
            'gateway_phone' => $gatewayPhone,
            'gateway_matches' => $gatewayPhone === $phone,
        ];
    }
}
