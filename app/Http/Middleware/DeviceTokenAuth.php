<?php

namespace App\Http\Middleware;

use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DeviceTokenAuth
{
    /**
     * Authenticate a medicine box by the X-Device-Token header (sha256 of the token is looked up).
     * The device is available to controllers as $request->attributes->get('device').
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $request->header('X-Device-Token', '');

        $device = $token === '' ? null : Device::findByPlainToken($token);

        if ($device === null) {
            return response()->json(['error' => 'invalid_token'], 401);
        }

        $device->loadMissing('family');

        if ($device->family !== null && ! $device->family->active) {
            return response()->json(['error' => 'family_inactive'], 403);
        }

        $request->attributes->set('device', $device);

        return $next($request);
    }
}
