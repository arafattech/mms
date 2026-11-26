<?php

namespace App\Http\Controllers\Family;

use App\Http\Controllers\Controller;
use App\Http\Requests\Family\AddTimesRequest;
use App\Http\Requests\Family\UpdateScheduleRequest;
use App\Models\Medicine;
use App\Models\Schedule;
use App\Services\MedicineService;
use App\Support\ScheduleSummary;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ScheduleController extends Controller
{
    public function __construct(private readonly MedicineService $medicines)
    {
    }

    public function create(Medicine $medicine): View
    {
        $this->authorize('update', $medicine);

        return view('family.schedules.create', ['medicine' => $medicine->load('member.device')]);
    }

    public function store(AddTimesRequest $request, Medicine $medicine): RedirectResponse
    {
        $this->authorize('update', $medicine);

        $schedule = $request->scheduleData();
        $this->medicines->addTimes($medicine, $request->times(), $schedule);

        $medicine->loadMissing('member');

        return redirect()
            ->route('medicines.edit', $medicine)
            ->with('success', ScheduleSummary::describe(
                $medicine->member->name,
                $medicine->member->device()->exists(),
                $request->times(),
                $medicine->slot,
                $schedule['days_mask']
            ));
    }

    public function edit(Schedule $schedule): View
    {
        $this->authorize('update', $schedule);

        return view('family.schedules.edit', ['schedule' => $schedule->load('medicine.member')]);
    }

    public function update(UpdateScheduleRequest $request, Schedule $schedule): RedirectResponse
    {
        $this->authorize('update', $schedule);

        $this->medicines->updateSchedule($schedule, $request->scheduleAttributes());

        return redirect()
            ->route('medicines.edit', $schedule->medicine_id)
            ->with('success', 'The dose time was saved.');
    }

    public function toggle(Schedule $schedule): RedirectResponse
    {
        $this->authorize('update', $schedule);

        $this->medicines->setScheduleEnabled($schedule, ! $schedule->enabled);

        return back()->with(
            'success',
            $schedule->enabled
                ? 'The dose time is switched on again.'
                : 'The dose time is switched off. The box will not remind for it.'
        );
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        $this->authorize('delete', $schedule);

        $medicineId = $schedule->medicine_id;
        $schedule->delete();

        return redirect()
            ->route('medicines.edit', $medicineId)
            ->with('success', 'The dose time was deleted.');
    }
}
