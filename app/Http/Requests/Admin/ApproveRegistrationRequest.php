<?php

namespace App\Http\Requests\Admin;

/**
 * Approving an account request creates a family + owner, so it needs the same fields as a new family.
 */
class ApproveRegistrationRequest extends StoreFamilyRequest
{
    /**
     * A request that was already handled (for example a double click on "Create account") skips
     * validation, so the controller can say "already handled" instead of "email already exists".
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        if (! $this->route('registrationRequest')->isPending()) {
            return [];
        }

        return parent::rules();
    }
}
