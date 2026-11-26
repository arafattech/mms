<?php

namespace App\Http\Requests\Family;

use App\Http\Requests\Family\Concerns\ScheduleFields;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Change one dose time: the time, the days, the dose and the dates.
 */
class UpdateScheduleRequest extends FormRequest
{
    use ScheduleFields;

    public function authorize(): bool
    {
        return $this->user()?->isFamilyMember() === true;
    }

    protected function medicineIsInsulin(): bool
    {
        return $this->route('schedule')->medicine->isInsulin();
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
        return $this->scheduleRules(manyTimes: false);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->scheduleMessages();
    }

    /**
     * @return array<string, mixed>
     */
    public function scheduleAttributes(): array
    {
        return $this->scheduleData() + ['time' => $this->input('time').':00'];
    }
}
