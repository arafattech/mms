<?php

namespace App\Http\Requests\Family;

use App\Http\Requests\Family\Concerns\ScheduleFields;
use App\Models\Medicine;
use App\Models\Member;
use App\Services\SlotAllocator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The add-medicine wizard: who, what, which compartment, when, how much. One submit creates the
 * medicine and one schedule row per time.
 */
class SaveMedicineRequest extends FormRequest
{
    use ScheduleFields;

    public function authorize(): bool
    {
        return $this->user()?->isFamilyMember() === true;
    }

    protected function medicineIsInsulin(): bool
    {
        return $this->input('kind') === Medicine::KIND_INSULIN;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareScheduleInput();

        $this->merge([
            'slot' => $this->filled('slot') ? $this->input('slot') : null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return $this->scheduleRules(manyTimes: true) + [
            'member_id' => ['required', 'integer', Rule::exists('members', 'id')->where('family_id', $this->user()->family_id)],
            'name' => ['required', 'string', 'max:255'],
            'strength' => ['nullable', 'string', 'max:60'],
            'kind' => ['required', Rule::in([Medicine::KIND_ORAL, Medicine::KIND_INSULIN])],
            'insulin_type' => [Rule::requiredIf($this->medicineIsInsulin()), 'nullable', Rule::in(Medicine::INSULIN_TYPES)],
            'slot' => ['nullable', 'integer'],
            'instructions' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('member_id') || $validator->errors()->has('slot')) {
                    return;
                }

                $member = Member::query()->find($this->input('member_id'));

                if ($member === null) {
                    return;
                }

                $error = app(SlotAllocator::class)->error($member, $this->filled('slot') ? (int) $this->input('slot') : null);

                if ($error !== null) {
                    $validator->errors()->add('slot', $error);
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function medicineData(): array
    {
        $insulin = $this->medicineIsInsulin();

        return [
            'name' => trim((string) $this->input('name')),
            'strength' => $this->input('strength') ?: null,
            'kind' => $this->input('kind'),
            'insulin_type' => $insulin ? $this->input('insulin_type') : null,
            'slot' => $this->filled('slot') ? (int) $this->input('slot') : null,
            'instructions' => $this->input('instructions') ?: null,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->scheduleMessages() + [
            'member_id.required' => 'Please choose who this medicine is for.',
            'member_id.exists' => 'Please choose one of your family members.',
            'name.required' => 'Please type the name of the medicine.',
            'kind.required' => 'Please choose if this is insulin or not.',
            'insulin_type.required' => 'Please choose the type of insulin.',
            'slot.integer' => 'Please choose a compartment from the picture.',
        ];
    }
}
