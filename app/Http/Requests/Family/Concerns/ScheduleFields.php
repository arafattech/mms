<?php

namespace App\Http\Requests\Family\Concerns;

use App\Models\Schedule;
use Illuminate\Validation\Rule;

/**
 * Shared form rules for "when and how much": times, days, dose, insulin units, meal, dates.
 * The request class says whether the medicine is insulin (units become required).
 */
trait ScheduleFields
{
    abstract protected function medicineIsInsulin(): bool;

    protected function prepareScheduleInput(): void
    {
        $times = array_map(fn ($time) => trim((string) $time), (array) $this->input('times', []));

        $this->merge([
            'times' => array_values(array_unique(array_filter($times, fn ($time) => $time !== ''))),
            'days' => array_values(array_unique(array_map('strval', (array) $this->input('days', [])))),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function scheduleRules(bool $manyTimes): array
    {
        $insulin = $this->medicineIsInsulin();
        $timeRule = ['regex:/^([01]\d|2[0-3]):[0-5]\d$/'];

        $rules = [
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['integer', 'between:0,6'],
            'dose_text' => [$insulin ? 'nullable' : 'required', 'string', 'max:60'],
            // Units only matter for insulin. A leftover value in the hidden field of a tablet is ignored, not validated.
            'insulin_units' => $insulin ? ['required', 'numeric', 'between:0.5,300'] : ['nullable'],
            'meal_relation' => ['nullable', Rule::in([Schedule::MEAL_ANY, Schedule::MEAL_BEFORE, Schedule::MEAL_AFTER])],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ];

        if ($manyTimes) {
            $rules['times'] = ['required', 'array', 'min:1', 'max:12'];
            $rules['times.*'] = $timeRule;
        } else {
            $rules['time'] = array_merge(['required'], $timeRule);
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function scheduleMessages(): array
    {
        return [
            'times.required' => 'Please add at least one time.',
            'times.max' => 'You can add up to 12 times.',
            'times.*.regex' => 'Please use times like 08:00.',
            'time.required' => 'Please choose the time.',
            'time.regex' => 'Please use a time like 08:00.',
            'days.required' => 'Please choose at least one day.',
            'days.min' => 'Please choose at least one day.',
            'dose_text.required' => 'Please say how much to take, for example "1 tablet".',
            'dose_text.max' => 'Please keep it short, under 60 letters.',
            'insulin_units.required' => 'Please type the number of insulin units your doctor prescribed.',
            'insulin_units.numeric' => 'Please type the units as a number, for example 8 or 7.5.',
            'insulin_units.between' => 'Insulin units must be between 0.5 and 300.',
            'start_date.date_format' => 'Please choose the start date again.',
            'end_date.date_format' => 'Please choose the end date again.',
            'end_date.after_or_equal' => 'The end date cannot be before the start date.',
        ];
    }

    /**
     * Times sorted from early to late, as "HH:MM".
     *
     * @return list<string>
     */
    public function times(): array
    {
        $times = (array) $this->input('times', []);
        sort($times);

        return array_values($times);
    }

    /**
     * Attributes shared by every schedule row created from this form.
     *
     * @return array<string, mixed>
     */
    public function scheduleData(): array
    {
        $insulin = $this->medicineIsInsulin();
        $units = $insulin && $this->filled('insulin_units') ? round((float) $this->input('insulin_units'), 1) : null;

        $doseText = trim((string) $this->input('dose_text'));
        if ($insulin && $doseText === '' && $units !== null) {
            $doseText = rtrim(rtrim(number_format($units, 1, '.', ''), '0'), '.').' units';
        }

        return [
            'days_mask' => Schedule::maskFromDays($this->input('days', [])),
            'dose_text' => $doseText,
            'insulin_units' => $units,
            'meal_relation' => $this->input('meal_relation') ?: Schedule::MEAL_ANY,
            'start_date' => $this->input('start_date') ?: null,
            'end_date' => $this->input('end_date') ?: null,
        ];
    }
}
