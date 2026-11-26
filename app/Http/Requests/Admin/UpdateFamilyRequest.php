<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFamilyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'owner_email' => strtolower(trim((string) $this->input('owner_email'))),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $ownerId = $this->route('family')->owner?->id;

        return [
            'family_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255', 'not_regex:/[\x00-\x1F\x7F]/', Rule::unique('users', 'email')->ignore($ownerId)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'family_name.required' => 'Please type the family name.',
            'owner_name.required' => 'Please type the owner name.',
            'owner_email.required' => 'Please type the owner email.',
            'owner_email.email' => 'That does not look like an email address.',
            'owner_email.unique' => 'A login with this email already exists. Use a different email.',
        ];
    }
}
