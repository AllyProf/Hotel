<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Services\HotelSecurityDeviceIntegrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SecurityDeviceController extends Controller
{
    public function __invoke(
        Request $request,
        string $publicId,
        HotelSecurityDeviceIntegrationService $integration,
    ): JsonResponse {
        $token = $request->header('X-Security-Device-Token') ?? $request->input('token');
        abort_unless(is_string($token) && $token !== '', 401);

        $payload = $request->validate([
            'event_type' => ['required', 'string', 'max:48'],
            'message' => ['nullable', 'string', 'max:255'],
            'external_event_id' => ['nullable', 'string', 'max:120'],
            'occurred_at' => ['nullable', 'date'],
            'metadata' => ['nullable', 'array'],
            'credential_code' => ['nullable', 'string', 'max:120'],
            'direction' => ['nullable', 'string', 'in:entry,exit'],
            'access_point' => ['nullable', 'string', 'max:120'],
            'detail' => ['nullable', 'string', 'max:255'],
        ]);

        $event = $integration->ingest($publicId, $token, $payload);

        return response()->json([
            'success' => true,
            'event_id' => $event->id,
        ]);
    }
}