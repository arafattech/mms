<?php

namespace App\Http\Controllers\Family;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\Member;
use App\Services\GlucoseStats;
use App\Services\TodayDoses;
use App\Support\GlucoseLevel;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The Diabetes section: overview of one diabetic member, and the insulin-only schedule.
 * Only members marked "Diabetic" of the user's own family can be opened (anyone else is a 403 or 404).
 */
class DiabetesController extends Controller
{
    /**
     * Pick a member. With only one diabetic member the page opens straight away.
     */
    public function index(Request $request, GlucoseStats $stats): View|RedirectResponse
    {
        $this->authorize('viewAny', Member::class);

        $members = $this->diabeticMembers($request);

        if ($members->count() === 1) {
            return redirect()->route('diabetes.show', $members->first());
        }

        return view('family.diabetes.index', [
            'members' => $members,
            'latest' => $members->mapWithKeys(fn (Member $member) => [$member->id => $stats->latest($member)]),
        ]);
    }

    public function show(Request $request, Member $member, TodayDoses $today, GlucoseStats $stats): View
    {
        $this->open($member);

        $card = $today->forMember($member, $member->device);
        $doses = $card['doses']->groupBy(fn (array $dose) => $dose['medicine']->isInsulin() ? 'insulin' : 'other');

        $latest = $stats->latest($member);

        return view('family.diabetes.show', [
            'member' => $member,
            'members' => $this->diabeticMembers($request),
            'device' => $member->device,
            'insulinDoses' => $doses->get('insulin', collect()),
            'otherDoses' => $doses->get('other', collect()),
            'todayText' => now($card['timezone'])->format('l, j F'),
            'latest' => $latest,
            'week' => $stats->summary($member, now()->subDays(7)),
            'defaultTime' => now($card['timezone'])->format('Y-m-d\TH:i'),
            'contexts' => GlucoseLevel::CONTEXTS,
        ]);
    }

    /**
     * Insulin only: every insulin medicine of the member with its dose times.
     */
    public function insulin(Request $request, Member $member): View
    {
        $this->open($member);

        $medicines = Medicine::query()
            ->with(['schedules' => fn ($query) => $query->orderBy('time')->orderBy('id')])
            ->where('member_id', $member->id)
            ->where('kind', Medicine::KIND_INSULIN)
            ->orderByDesc('active')
            ->orderBy('slot')
            ->orderBy('id')
            ->get();

        return view('family.diabetes.insulin', [
            'member' => $member,
            'members' => $this->diabeticMembers($request),
            'device' => $member->device,
            'medicines' => $medicines,
        ]);
    }

    /**
     * The member must be in the user's family (403 otherwise) and marked diabetic (404 otherwise).
     */
    private function open(Member $member): void
    {
        $this->authorize('view', $member);

        abort_unless($member->isDiabetic(), 404);
    }

    /**
     * @return Collection<int, Member>
     */
    private function diabeticMembers(Request $request)
    {
        return Member::query()
            ->where('family_id', $request->user()->family_id)
            ->where('type', Member::TYPE_DIABETIC)
            ->with('device')
            ->orderBy('id')
            ->get();
    }
}
