<?php

namespace App\Http\Requests\Site;

use App\Models\RegistrationRequest;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Public "request an account" form. It only asks the company to open an account:
 * no password, no login is created here.
 */
class RequestAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => strtolower(trim((string) $this->input('email'))),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'family_name' => ['required', 'string', 'max:255'],
            'contact_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'not_regex:/[\x00-\x1F\x7F]/'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s()]{6,40}$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'member_count' => ['nullable', 'integer', 'between:1,20'],
            'message' => ['nullable', 'string', 'max:2000'],
            // Honeypot: hidden from people, bots fill it in.
            'company_url' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                // Bots get no hints about existing accounts.
                if ($this->isSpam() || $validator->errors()->has('email')) {
                    return;
                }

                $email = (string) $this->input('email');

                if (User::query()->where('email', $email)->exists()) {
                    $validator->errors()->add('email', 'This email already has an account. Please log in.');
                } elseif (RegistrationRequest::query()
                    ->where('email', $email)
                    ->where('status', RegistrationRequest::STATUS_PENDING)
                    ->exists()) {
                    $validator->errors()->add('email', 'We already have a request from this email. Our team will contact you soon.');
                }
            },
        ];
    }

    public function isSpam(): bool
    {
        return filled($this->input('company_url'));
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'family_name.required' => 'Please tell us your family name, for example "Rahman Family".',
            'contact_name.required' => 'Please type your name.',
            'email.required' => 'Please type your email address.',
            'email.email' => 'That does not look like an email address.',
            'phone.required' => 'Please type a phone number so we can call you.',
            'phone.regex' => 'Please type a phone number with digits only (you may use + and -).',
            'member_count.integer' => 'Please type a number, for example 3.',
            'member_count.between' => 'Please type a number between 1 and 20.',
            'message.max' => 'Please keep your message under 2000 letters.',
        ];
    }
}
