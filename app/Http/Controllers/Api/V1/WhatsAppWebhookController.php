<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\WhatsAppOrderService;
use App\Services\WhatsAppSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WhatsAppWebhookController extends Controller
{
    public function __invoke(Request $request, WhatsAppOrderService $service, WhatsAppSettingService $settings): JsonResponse
    {
        $secret = (string) config('services.whatsapp.webhook_secret');
        abort_if($secret === '', 503, 'WhatsApp webhook belum dikonfigurasi.');
        abort_unless(hash_equals('sha256='.hash_hmac('sha256', $request->getContent(), $secret), (string) $request->header('X-Hub-Signature-256')), 401);
        abort_if(strlen($request->getContent()) > 65536, 413);

        $data = $request->validate([
            'event' => ['required', 'string', 'max:80'],
            'device_id' => ['required', 'string', 'max:120'],
        ]);

        $phone = $settings->phone();
        $configuredDeviceId = trim((string) config('services.whatsapp.device_id'));
        $normalizedDeviceId = preg_replace('/:\d+@/', '@', $data['device_id']);
        $validDeviceIds = array_values(array_filter(array_unique([
            $phone.'@s.whatsapp.net',
            $phone,
            $configuredDeviceId,
        ])));
        if ($data['event'] !== 'message' || ! in_array($normalizedDeviceId, $validDeviceIds, true)) {
            return response()->json(['status' => 'IGNORED']);
        }

        $payloadData = $request->validate([
            'payload.id' => ['required', 'string', 'max:150'],
            'payload.from' => ['required', 'string', 'max:120'],
            'payload.chat_id' => ['required', 'string', 'max:120'],
            'payload.is_from_me' => ['required', 'boolean'],
            'payload.body' => ['nullable', 'string', 'max:1000'],
        ]);
        $message = $payloadData['payload'];

        if (
            $message['is_from_me']
            || ! preg_match('/^\d+(?::\d+)?@(s\.whatsapp\.net|lid)$/D', $message['chat_id'])
            || ! preg_match('/^\d+(?::\d+)?@(s\.whatsapp\.net|lid)$/D', $message['from'])
        ) {
            return response()->json(['status' => 'IGNORED']);
        }

        return response()->json($service->receive($message, $data['device_id']));
    }
}
