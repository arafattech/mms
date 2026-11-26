<?php

namespace App\Http\Requests\Family;

use App\Models\Member;
use App\Services\HistoryReport;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * Filters of the History page and of its CSV download (same rules for both).
 */
class HistoryFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isFamilyMember() === true;
    }

    protected function prepareForValidation(): void
    {
        // Empty boxes in the filter form mean "no filter".
        $this->merge([
            'member' => $this->input('member') ?: null,
            'status' => $this->input('status') ?: null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'member' => ['nullable', 'integer', Rule::exists('members', 'id')->where('family_id', $this->user()->family_id)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'status' => ['nullable', Rule::in(HistoryReport::STATUSES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'member.exists' => 'Please choose one of your family members.',
            'from.date_format' => 'Please choose the start date again.',
            'to.date_format' => 'Please choose the end date again.',
            'to.after_or_equal' => 'The end date cannot be before the start date.',
            'status.in' => 'Please choose a status from the list.',
        ];
    }

    /**
     * The filters with defaults filled in.
     *
     * @param  Collection<int, Member>  $members
     * @return array{member: ?int, from: string, to: string, status: ?string}
     */
    public function filters(HistoryReport $report, Collection $members): array
    {
        $default = $report->defaultRange($members);

        $from = $this->input('from') ?: $default['from'];
        $to = $this->input('to') ?: $default['to'];

        // A very long range only slows the page down: keep at most one year ending at "to".
        $earliest = Carbon::parse($to)->subDays(HistoryReport::MAX_DAYS - 1)->format('Y-m-d');
        if ($from < $earliest) {
            $from = $earliest;
        }

        return [
            'member' => $this->input('member') !== null ? (int) $this->input('member') : null,
            'from' => $from,
            'to' => $to,
            'status' => $this->input('status'),
        ];
    }
}
