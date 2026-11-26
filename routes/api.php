<?php

use App\Http\Controllers\Api\DeviceSyncController;
use Illuminate\Support\Facades\Route;

// Medicine box (ESP32) API. Authenticated by the X-Device-Token header.
// throttle runs first so wrong tokens are rate limited too.
Route::middleware(['throttle:60,1', 'device.token'])->group(function () {
    Route::post('/device/sync', DeviceSyncController::class)->name('api.device.sync');
});
