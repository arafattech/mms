<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * New family + owner login. Also used (as parent) for approving an account request.
 */
class StoreFamilyRequest extends FormRequest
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
        return [
            'family_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255', 'not_regex:/[\x00-\x1F\x7F]/', 'unique:users,email'],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'family_name.required' => 'Please type the family name, for example "Rahman Family".',
            'owner_name.required' => 'Please type the name of the person who will manage the account.',
            'owner_email.required' => 'Please type the email the owner will use to log in.',
            'owner_email.email' => 'That does not look like an email address.',
            'owner_email.unique' => 'A login with this email already exists. Use a different email.',
            'password.min' => 'The temporary password needs at least 8 characters (or leave it empty to make one).',
        ];
    }
}
