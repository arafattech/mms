<?php

namespace App\Http\Requests\Family;

use App\Models\GlucoseReading;
use App\Models\Member;
use App\Services\TodayDoses;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Add or change one glucose reading. The time is typed in the member's box timezone and stored in UTC.
 */
class GlucoseRequest extends FormRequest
{
    public const MIN = 20;

    public const MAX = 600;

    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null || ! $user->isFamilyMember()) {
            return false;
        }

        // The family check comes before validation, so another family's member is a 403, not a form error.
        $reading = $this->route('reading');

        return $reading instanceof GlucoseReading
            ? $user->can('update', $reading)
            : $user->can('view', $this->member());
    }

    /**
     * The member the reading belongs to (from the route: /diabetes/{member}/glucose or /glucose/{reading}).
     */
    public function member(): Member
    {
        $reading = $this->route('reading');

        return $reading instanceof GlucoseReading ? $reading->member : $this->route('member');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'value_mgdl' => ['required', 'integer', 'between:'.self::MIN.','.self::MAX],
            'context' => ['required', Rule::in(GlucoseReading::CONTEXTS)],
            'measured_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('measured_at')) {
                    return;
                }

                if ($this->measuredAtUtc()->gt(now()->addMinutes(5))) {
                    $validator->errors()->add('measured_at', 'The time cannot be in the future.');
                }
            },
        ];
    }

    public function measuredAtUtc(): Carbon
    {
        $member = $this->member();
        $timezone = app(TodayDoses::class)->timezoneFor($member->device);

        return Carbon::createFromFormat('Y-m-d\TH:i', (string) $this->input('measured_at'), $timezone)->utc();
    }

    /**
     * @return array<string, mixed>
     */
    public function readingData(): array
    {
        return [
            'value_mgdl' => (int) $this->input('value_mgdl'),
            'context' => $this->input('context'),
            'measured_at' => $this->measuredAtUtc(),
            'note' => $this->input('note') ?: null,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'value_mgdl.required' => 'Please type the glucose number from the meter.',
            'value_mgdl.integer' => 'Please type the number without a decimal point, for example 126.',
            'value_mgdl.between' => 'Please check the number. A glucose reading is usually between '.self::MIN.' and '.self::MAX.' mg/dL.',
            'context.required' => 'Please choose when it was measured.',
            'context.in' => 'Please choose when it was measured from the list.',
            'measured_at.required' => 'Please choose the date and time.',
            'measured_at.date_format' => 'Please choose the date and time again.',
            'note.max' => 'Please keep the note short, under 255 letters.',
        ];
    }
}
