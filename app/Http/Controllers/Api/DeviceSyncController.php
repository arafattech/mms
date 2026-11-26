<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SyncRequest;
use App\Models\Device;
use App\Services\DeviceSyncService;
use Illuminate\Http\JsonResponse;

class DeviceSyncController extends Controller
{
    /**
     * POST /api/device/sync - the one endpoint the ESP32 box talks to.
     */
    public function __invoke(SyncRequest $request, DeviceSyncService $service): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        // JSON_PRESERVE_ZERO_FRACTION keeps "temp_min":2.0 and "units":8.0 exactly as in the firmware contract.
        return response()->json(
            $service->handle($device, $request->validated(), (string) $request->ip()),
            200,
            [],
            JSON_PRESERVE_ZERO_FRACTION
        );
    }
}
