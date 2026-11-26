<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The family's home Wi-Fi name and password. Empty name = remove the Wi-Fi.
 */
class UpdateFamilyWifiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'wifi_ssid' => trim((string) $this->input('wifi_ssid')),
            'wifi_password' => (string) $this->input('wifi_password'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'wifi_ssid' => ['nullable', 'string', 'not_regex:/[\x00-\x1F\x7F]/', function (string $attribute, mixed $value, \Closure $fail) {
                // A Wi-Fi name is at most 32 BYTES (one Bengali letter takes 3).
                if (strlen((string) $value) > 32) {
                    $fail('The Wi-Fi name can be at most 32 bytes (about 32 English letters).');
                }
            }],
            // WPA2 passwords are 8 to 63 characters. Empty is allowed for an open Wi-Fi.
            'wifi_password' => ['nullable', 'string', 'not_regex:/[\x00-\x1F\x7F]/', function (string $attribute, mixed $value, \Closure $fail) {
                $length = strlen((string) $value);

                if ($length !== 0 && ($length < 8 || $length > 63)) {
                    $fail('A Wi-Fi password has 8 to 63 characters (or leave it empty for an open Wi-Fi).');
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'wifi_ssid.not_regex' => 'The Wi-Fi name has a character that is not allowed.',
            'wifi_password.not_regex' => 'The Wi-Fi password has a character that is not allowed.',
        ];
    }
}
