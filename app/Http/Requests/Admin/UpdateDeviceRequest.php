<?php

namespace App\Http\Requests\Admin;

use App\Models\Device;
use App\Models\Medicine;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Edit the details of a box: serial, name and number of compartments.
 * Who owns the box is changed with "assign", not here.
 */
class UpdateDeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['serial' => strtoupper(trim((string) $this->input('serial')))]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var Device $device */
        $device = $this->route('device');

        return [
            'serial' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('devices', 'serial')->ignore($device->id)],
            'name' => ['required', 'string', 'max:255'],
            'slot_count' => ['required', 'integer', 'between:'.Device::MIN_SLOTS.','.Device::MAX_SLOTS],
        ];
    }

    /**
     * A box can not lose a compartment that still has medicine assigned to it.
     *
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [
            function ($validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var Device $device */
                $device = $this->route('device');

                if ($device->member_id === null) {
                    return;
                }

                $highest = (int) Medicine::query()->where('member_id', $device->member_id)->max('slot');

                if ($highest > (int) $this->input('slot_count')) {
                    $validator->errors()->add('slot_count', "The family already uses compartment {$highest}. Choose {$highest} or more, or ask the family to move that medicine first.");
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'serial.required' => 'Please type the serial number, for example SMMS-0001.',
            'serial.regex' => 'The serial can only have letters, numbers, dash (-) and underscore (_).',
            'serial.unique' => 'A box with this serial already exists.',
            'name.required' => 'Please type a name for the box.',
            'slot_count.required' => 'Please choose how many compartments the box has.',
            'slot_count.between' => 'A box has between '.Device::MIN_SLOTS.' and '.Device::MAX_SLOTS.' compartments.',
        ];
    }
}
