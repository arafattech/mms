<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Body sent by the ESP32 box. Field names are fixed by the firmware.
 *
 * Validation is deliberately loose: a box must never be locked out of syncing because one
 * optional field looks odd. Single events are checked one by one in DeviceSyncService.
 */
class SyncRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authenticated by the device.token middleware.
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'fw' => ['nullable', 'string', 'max:32'],
            'mac' => ['nullable', 'string', 'max:32'],
            'rssi' => ['nullable', 'integer', 'between:-150,0'],
            'ip' => ['nullable', 'string', 'max:45'],
            'uptime' => ['nullable', 'integer', 'min:0'],
            'schedule_version' => ['nullable', 'integer', 'min:0'],
            'time_valid' => ['nullable', 'boolean'],
            'device_time' => ['nullable', 'integer', 'min:0'],
            'temp_c' => ['nullable', 'numeric', 'between:-60,150'],
            'temp_alarm' => ['nullable', 'boolean'],
            'events' => ['nullable', 'array', 'max:200'],
            'events.*' => ['array'],
        ];
    }
}
