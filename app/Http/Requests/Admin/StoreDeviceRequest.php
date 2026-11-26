<?php

namespace App\Http\Requests\Admin;

use App\Models\Device;
use Illuminate\Foundation\Http\FormRequest;

class StoreDeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'serial' => strtoupper(trim((string) $this->input('serial'))),
            'family_id' => $this->input('family_id') ?: null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'serial' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/', 'unique:devices,serial'],
            'name' => ['required', 'string', 'max:255'],
            'slot_count' => ['required', 'integer', 'between:'.Device::MIN_SLOTS.','.Device::MAX_SLOTS],
            'family_id' => ['nullable', 'integer', 'exists:families,id'],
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
            'family_id.exists' => 'That family does not exist.',
        ];
    }
}
