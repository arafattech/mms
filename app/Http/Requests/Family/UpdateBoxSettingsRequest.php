<?php

namespace App\Http\Requests\Family;

use App\Support\TimezoneOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Settings of one box. The box reads them with its next sync (the schedule version goes up).
 */
class UpdateBoxSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isFamilyMember() === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $device = $this->route('device');

        return [
            'tz_offset_min' => ['required', 'integer', Rule::in(array_keys(TimezoneOptions::forCurrent($device->tz_offset_min)))],
            'snooze_minutes' => ['required', 'integer', 'between:1,30'],
            'missed_after_minutes' => ['required', 'integer', 'between:5,240', 'gt:snooze_minutes'],
            'sync_interval_sec' => ['required', 'integer', 'between:15,600'],
            'buzzer_enabled' => ['nullable', 'boolean'],
            'temp_monitor' => ['nullable', 'boolean'],
            'temp_min' => ['required', 'numeric', 'between:-10,30'],
            'temp_max' => ['required', 'numeric', 'between:0,45', 'gt:temp_min'],
            'slot_labels' => ['nullable', 'array'],
            'slot_labels.*' => ['nullable', 'string', 'max:20', 'not_regex:/[\x00-\x1F\x7F]/'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        return [
            'tz_offset_min' => (int) $this->input('tz_offset_min'),
            'snooze_minutes' => (int) $this->input('snooze_minutes'),
            'missed_after_minutes' => (int) $this->input('missed_after_minutes'),
            'sync_interval_sec' => (int) $this->input('sync_interval_sec'),
            'buzzer_enabled' => $this->boolean('buzzer_enabled'),
            'temp_monitor' => $this->boolean('temp_monitor'),
            'temp_min' => round((float) $this->input('temp_min'), 1),
            'temp_max' => round((float) $this->input('temp_max'), 1),
        ];
    }

    /**
     * One name per compartment, in order. An empty name means "use the default name".
     *
     * @return list<string>
     */
    public function slotLabels(): array
    {
        $device = $this->route('device');
        $given = (array) $this->input('slot_labels', []);
        $labels = [];

        for ($number = 1; $number <= (int) $device->slot_count; $number++) {
            $labels[] = trim((string) ($given[$number] ?? ''));
        }

        return $labels;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tz_offset_min.in' => 'Please choose a timezone from the list.',
            'snooze_minutes.between' => 'Snooze can be 1 to 30 minutes.',
            'missed_after_minutes.between' => 'A dose counts as missed after 5 to 240 minutes.',
            'missed_after_minutes.gt' => 'The "missed after" time must be longer than the snooze time.',
            'sync_interval_sec.between' => 'The box can check in every 15 to 600 seconds.',
            'temp_min.between' => 'The lowest safe temperature should be between -10 and 30 °C.',
            'temp_max.between' => 'The highest safe temperature should be between 0 and 45 °C.',
            'slot_labels.*.max' => 'A compartment name can have at most 20 letters.',
            'slot_labels.*.not_regex' => 'A compartment name has a character that is not allowed.',
            'temp_max.gt' => 'The highest temperature must be more than the lowest.',
        ];
    }
}
