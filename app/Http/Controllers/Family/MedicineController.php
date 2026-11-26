<?php

namespace App\Http\Controllers\Family;

use App\Http\Controllers\Controller;
use App\Http\Requests\Family\SaveMedicineRequest;
use App\Http\Requests\Family\UpdateMedicineRequest;
use App\Models\Medicine;
use App\Models\Member;
use App\Services\MedicineService;
use App\Services\SlotAllocator;
use App\Services\WeeklyTimetable;
use App\Support\ScheduleSummary;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MedicineController extends Controller
{
    public function __construct(
        private readonly MedicineService $medicines,
        private readonly SlotAllocator $slots,
    ) {
    }

    /**
     * Medicines and dose times of one member, with the weekly timetable and the Test box button.
     */
    public function index(Request $request, WeeklyTimetable $timetable): View|RedirectResponse
    {
        $this->authorize('viewAny', Medicine::class);

        $members = $this->familyMembers($request);

        if ($members->isEmpty()) {
            return redirect()->route('members.create')->with('warning', 'Add a family member first. Then you can add their medicines.');
        }

        $member = $members->firstWhere('id', $request->integer('member')) ?? $members->first();

        $medicines = Medicine::query()
            ->with(['schedules' => fn ($query) => $query->orderBy('time')->orderBy('id')])
            ->where('member_id', $member->id)
            ->orderByDesc('active')
            ->orderBy('slot')
            ->orderBy('id')
            ->get();

        return view('family.medicines.index', [
            'members' => $members,
            'member' => $member,
            'device' => $member->device,
            'medicines' => $medicines,
            'timetable' => $timetable->forMember($member),
        ]);
    }

    /**
     * The add-medicine wizard.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $this->authorize('create', Medicine::class);

        $members = $this->familyMembers($request);

        if ($members->isEmpty()) {
            return redirect()->route('members.create')->with('warning', 'Add a family member first. Then you can add their medicines.');
        }

        $selected = old('member_id', $request->query('member', $members->count() === 1 ? $members->first()->id : null));

        return view('family.medicines.create', [
            'members' => $members,
            'selectedMemberId' => $selected !== null ? (int) $selected : null,
            'contents' => $members->mapWithKeys(fn (Member $member) => [$member->id => $this->slots->contents($member)])->all(),
        ]);
    }

    public function store(SaveMedicineRequest $request): RedirectResponse
    {
        $this->authorize('create', Medicine::class);

        $member = Member::query()->findOrFail($request->integer('member_id'));
        $this->authorize('update', $member);

        $schedule = $request->scheduleData();
        $medicine = $this->medicines->create($member, $request->medicineData(), $request->times(), $schedule);

        return redirect()
            ->route('medicines.index', ['member' => $member->id])
            ->with('success', ScheduleSummary::describe(
                $member->name,
                $member->device()->exists(),
                $request->times(),
                $medicine->slot,
                $schedule['days_mask']
            ));
    }

    public function edit(Medicine $medicine): View
    {
        $this->authorize('update', $medicine);

        $medicine->load(['member.device', 'schedules' => fn ($query) => $query->orderBy('time')->orderBy('id')]);

        return view('family.medicines.edit', [
            'medicine' => $medicine,
            'member' => $medicine->member,
            'device' => $medicine->member->device,
            'contents' => $this->slots->contents($medicine->member, $medicine->id),
        ]);
    }

    public function update(UpdateMedicineRequest $request, Medicine $medicine): RedirectResponse
    {
        $this->authorize('update', $medicine);

        $this->medicines->update($medicine, $request->medicineData());

        return redirect()
            ->route('medicines.edit', $medicine)
            ->with('success', "{$medicine->name} was saved.");
    }

    /**
     * Switch a medicine off (the box stops reminding) or on again.
     */
    public function toggle(Medicine $medicine): RedirectResponse
    {
        $this->authorize('update', $medicine);

        try {
            $this->medicines->setActive($medicine, ! $medicine->active);
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->errors()['slot'][0].' Choose another compartment for this medicine first.');
        }

        return back()->with(
            'success',
            $medicine->active
                ? "{$medicine->name} is switched on again."
                : "{$medicine->name} is switched off. The box stops reminding for it."
        );
    }

    public function destroy(Medicine $medicine): RedirectResponse
    {
        $this->authorize('delete', $medicine);

        $memberId = $medicine->member_id;
        $name = $medicine->name;
        $medicine->delete();

        return redirect()
            ->route('medicines.index', ['member' => $memberId])
            ->with('success', "{$name} was deleted with its dose times and history.");
    }

    /**
     * @return Collection<int, Member>
     */
    private function familyMembers(Request $request)
    {
        return Member::query()
            ->where('family_id', $request->user()->family_id)
            ->with('device')
            ->orderBy('id')
            ->get();
    }
}
