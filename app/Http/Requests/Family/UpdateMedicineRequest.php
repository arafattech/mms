<?php

namespace App\Http\Requests\Family;

use App\Models\Medicine;
use App\Services\SlotAllocator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Edit a medicine. Its kind (tablet or insulin) is fixed; to change it, add a new medicine.
 */
class UpdateMedicineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isFamilyMember() === true;
    }

    private function medicine(): Medicine
    {
        return $this->route('medicine');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slot' => $this->filled('slot') ? $this->input('slot') : null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'strength' => ['nullable', 'string', 'max:60'],
            'insulin_type' => [Rule::requiredIf($this->medicine()->isInsulin()), 'nullable', Rule::in(Medicine::INSULIN_TYPES)],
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
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $medicine = $this->medicine();
                $error = app(SlotAllocator::class)->error(
                    $medicine->member,
                    $this->filled('slot') ? (int) $this->input('slot') : null
                );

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
        return [
            'name' => trim((string) $this->input('name')),
            'strength' => $this->input('strength') ?: null,
            'insulin_type' => $this->medicine()->isInsulin() ? $this->input('insulin_type') : null,
            'slot' => $this->filled('slot') ? (int) $this->input('slot') : null,
            'instructions' => $this->input('instructions') ?: null,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Please type the name of the medicine.',
            'insulin_type.required' => 'Please choose the type of insulin.',
            'slot.integer' => 'Please choose a compartment from the picture.',
        ];
    }
}
