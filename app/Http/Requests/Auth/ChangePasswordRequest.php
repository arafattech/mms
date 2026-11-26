<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Please type your current password.',
            'current_password.current_password' => 'Your current password is not correct.',
            'password.required' => 'Please type a new password.',
            'password.confirmed' => 'The two new passwords are not the same.',
            'password.different' => 'Your new password must be different from the current one.',
            'password.min' => 'Your new password must have at least 8 characters.',
        ];
    }
}
