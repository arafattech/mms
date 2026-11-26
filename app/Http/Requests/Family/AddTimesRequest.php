<?php

namespace App\Http\Requests\Family;

use App\Http\Requests\Family\Concerns\ScheduleFields;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Add one or more dose times to a medicine that already exists.
 */
class AddTimesRequest extends FormRequest
{
    use ScheduleFields;

    public function authorize(): bool
    {
        return $this->user()?->isFamilyMember() === true;
    }

    protected function medicineIsInsulin(): bool
    {
        return $this->route('medicine')->isInsulin();
    }

    protected function prepareForValidation(): void
    {
        $this->prepareScheduleInput();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return $this->scheduleRules(manyTimes: true);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->scheduleMessages();
    }
}
