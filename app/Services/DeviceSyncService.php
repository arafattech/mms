<?php

namespace App\Services;

use App\Models\Device;
use App\Models\DeviceEvent;
use App\Models\DoseLog;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DeviceSyncService
{
    /**
     * Commands the box understands. A pending command is delivered once, then cleared.
     *
     * @var list<string>
     */
    public const COMMANDS = ['test'];

    public const MAX_SCHEDULES = 40;

    public const NAME_MAX_BYTES = 23;

    public const DOSE_MAX_BYTES = 19;

    /**
     * Process one sync request and build the response body.
     *
     * @param  array<string, mixed>  $payload  validated request data
     * @return array<string, mixed>
     */
    public function handle(Device $device, array $payload, string $requestIp): array
    {
        $this->updateDeviceRow($device, $payload, $requestIp);

        $acceptedUids = $this->processEvents($device, (array) ($payload['events'] ?? []));

        // Read the version after everything above, so the box gets the newest one.
        $currentVersion = (int) Device::query()->whereKey($device->getKey())->value('schedule_version');
        $device->schedule_version = $currentVersion;

        $response = [
            'server_time' => now()->timestamp,
            'config' => $this->config($device),
            'schedule_version' => $currentVersion,
        ];

        $requestVersion = $payload['schedule_version'] ?? null;

        if ($requestVersion === null || (int) $requestVersion !== $currentVersion) {
            $response['schedules'] = $this->schedules($device);
        }

        $response['commands'] = $this->takeCommands($device);
        $response['accepted_uids'] = $acceptedUids;

        return $response;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function updateDeviceRow(Device $device, array $payload, string $requestIp): void
    {
        $ip = $payload['ip'] ?? null;

        $device->last_seen_at = now();
        $device->last_ip = is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP) ? $ip : $requestIp;

        $map = [
            'rssi' => 'last_rssi',
            'fw' => 'fw_version',
            'mac' => 'mac',
            'temp_c' => 'last_temp_c',
            'temp_alarm' => 'temp_alarm',
            'time_valid' => 'time_valid',
        ];

        foreach ($map as $field => $column) {
            if (array_key_exists($field, $payload) && $payload[$field] !== null) {
                $device->{$column} = $payload[$field];
            }
        }

        $device->save();
    }

    /**
     * Store every event once (by uid) and apply it to its dose log.
     *
     * @param  array<int, mixed>  $events
     * @return list<string> every uid the box may now forget
     */
    private function processEvents(Device $device, array $events): array
    {
        $accepted = [];

        foreach ($events as $event) {
            if (! is_array($event)) {
                continue;
            }

            $uid = isset($event['uid']) && is_scalar($event['uid']) ? trim((string) $event['uid']) : '';

            if ($uid === '' || strlen($uid) > 64) {
                continue;
            }

            // Always acknowledge a uid, even if the event cannot be used, so the box never resends it forever.
            $accepted[] = $uid;

            $type = $event['type'] ?? null;

            if (! in_array($type, DeviceEvent::TYPES, true)) {
                continue;
            }

            DB::transaction(function () use ($device, $event, $uid, $type) {
                $this->storeEvent($device, $event, $uid, $type);
            });
        }

        return array_values(array_unique($accepted));
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function storeEvent(Device $device, array $event, string $uid, string $type): void
    {
        $occurredAt = $this->fromEpoch($event['occurred_at'] ?? null) ?? now();
        $scheduledFor = ($this->fromEpoch($event['scheduled_for'] ?? null) ?? $occurredAt)->copy()->startOfMinute();
        $scheduleId = isset($event['schedule_id']) && is_numeric($event['schedule_id']) ? (int) $event['schedule_id'] : null;

        $deviceEvent = DeviceEvent::query()->firstOrCreate(
            ['uid' => $uid],
            [
                'device_id' => $device->id,
                'type' => $type,
                'schedule_id' => $scheduleId,
                'scheduled_for' => $scheduledFor,
                'occurred_at' => $occurredAt,
            ]
        );

        // A repeated uid (box did not hear our answer) must not count twice.
        // A uid that belongs to another box is acknowledged but ignored.
        if (! $deviceEvent->wasRecentlyCreated || $scheduleId === null || $device->member_id === null) {
            return;
        }

        $schedule = Schedule::query()->find($scheduleId);

        // The schedule may be gone, and a box may only report schedules of its own member.
        if ($schedule === null || (int) $schedule->member_id !== (int) $device->member_id) {
            return;
        }

        $this->applyToDoseLog($schedule, $type, $scheduledFor, $occurredAt);
    }

    private function applyToDoseLog(Schedule $schedule, string $type, Carbon $scheduledFor, Carbon $occurredAt): void
    {
        $log = DoseLog::query()->createOrFirst(
            ['schedule_id' => $schedule->id, 'scheduled_for' => $scheduledFor],
            ['member_id' => $schedule->member_id]
        );

        switch ($type) {
            case DeviceEvent::TYPE_CONFIRMED:
                if ($log->status !== DoseLog::STATUS_CONFIRMED) {
                    $log->status = DoseLog::STATUS_CONFIRMED;
                    $log->confirmed_at = $occurredAt;
                }
                break;

            case DeviceEvent::TYPE_SNOOZED:
                $log->snooze_count = min(255, $log->snooze_count + 1);
                if (! in_array($log->status, [DoseLog::STATUS_CONFIRMED, DoseLog::STATUS_MISSED], true)) {
                    $log->status = DoseLog::STATUS_SNOOZED;
                }
                break;

            case DeviceEvent::TYPE_MISSED:
                if ($log->status !== DoseLog::STATUS_CONFIRMED) {
                    $log->status = DoseLog::STATUS_MISSED;
                }
                break;
        }

        $log->save();
    }

    /**
     * @return array<string, mixed>
     */
    private function config(Device $device): array
    {
        $config = [
            'tz_offset_min' => (int) $device->tz_offset_min,
            'slot_count' => (int) $device->slot_count,
            'snooze_minutes' => (int) $device->snooze_minutes,
            'missed_after_minutes' => (int) $device->missed_after_minutes,
            'sync_interval_sec' => (int) $device->sync_interval_sec,
            'buzzer_enabled' => (bool) $device->buzzer_enabled,
            'temp_monitor' => (bool) $device->temp_monitor,
            'temp_min' => (float) $device->temp_min,
            'temp_max' => (float) $device->temp_max,
        ];

        // The family's home Wi-Fi, only when the company has set one. The box joins it and keeps the old one if that fails.
        $family = $device->family;

        if ($family !== null && $family->hasWifi()) {
            $config['wifi_ssid'] = (string) $family->wifi_ssid;
            $config['wifi_password'] = (string) $family->wifi_password;
        }

        return $config;
    }

    /**
     * Enabled schedules of ACTIVE medicines of the box's member, in the box's wire format.
     *
     * @return list<array<string, mixed>>
     */
    private function schedules(Device $device): array
    {
        if ($device->member_id === null) {
            return [];
        }

        return Schedule::query()
            ->with('medicine')
            ->where('member_id', $device->member_id)
            ->where('enabled', true)
            ->whereHas('medicine', fn ($query) => $query->where('active', true))
            ->orderBy('time')
            ->orderBy('id')
            ->limit(self::MAX_SCHEDULES)
            ->get()
            ->map(fn (Schedule $schedule) => [
                'id' => $schedule->id,
                'name' => mb_strcut($schedule->medicine->name, 0, self::NAME_MAX_BYTES),
                'dose' => mb_strcut($schedule->dose_text, 0, self::DOSE_MAX_BYTES),
                'kind' => $schedule->medicine->kind,
                'units' => $schedule->insulin_units === null ? 0 : (float) $schedule->insulin_units,
                'meal' => $schedule->meal_relation,
                'slot' => (int) ($schedule->medicine->slot ?? 0),
                'time' => $schedule->timeHm(),
                'days' => (int) $schedule->days_mask,
                'start' => $schedule->start_date?->format('Y-m-d') ?? '',
                'end' => $schedule->end_date?->format('Y-m-d') ?? '',
            ])
            ->values()
            ->all();
    }

    /**
     * Return the pending command once and clear it. The conditional update makes sure two
     * overlapping syncs cannot both receive it.
     *
     * @return list<string>
     */
    private function takeCommands(Device $device): array
    {
        $pending = Device::query()->whereKey($device->getKey())->value('pending_command');

        if (! in_array($pending, self::COMMANDS, true)) {
            return [];
        }

        $cleared = Device::query()
            ->whereKey($device->getKey())
            ->where('pending_command', $pending)
            ->update(['pending_command' => null]);

        $device->pending_command = null;

        return $cleared === 1 ? [$pending] : [];
    }

    private function fromEpoch(mixed $value): ?Carbon
    {
        if (! is_numeric($value) || (int) $value <= 0) {
            return null;
        }

        return Carbon::createFromTimestampUTC((int) $value);
    }
}
