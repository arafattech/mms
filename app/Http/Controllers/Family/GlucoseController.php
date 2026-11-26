<?php

namespace App\Http\Controllers\Family;

use App\Http\Controllers\Controller;
use App\Http\Requests\Family\GlucoseRequest;
use App\Models\GlucoseReading;
use App\Models\Member;
use App\Services\GlucoseStats;
use App\Services\TodayDoses;
use App\Support\Csv;
use App\Support\GlucoseLevel;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The glucose log of a diabetic member: add, change, delete, chart and CSV.
 */
class GlucoseController extends Controller
{
    /**
     * Windows the chart, the table and the CSV can show.
     *
     * @var list<int>
     */
    private const WINDOWS = [7, 14, 30, 90];

    /**
     * A reading this far from the usual range gets a short safety note (no advice about doses).
     */
    private const VERY_LOW = 54;

    private const VERY_HIGH = 400;

    public function __construct(private readonly GlucoseStats $stats, private readonly TodayDoses $today)
    {
    }

    public function index(Request $request, Member $member): View
    {
        $this->open($member);

        $days = $this->days($request);
        $from = now()->subDays($days);
        $timezone = $this->today->timezoneFor($member->device);

        $readings = $this->stats->window($member, $from)
            ->with('enteredBy')
            ->orderByDesc('measured_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('family.glucose.index', [
            'member' => $member,
            'device' => $member->device,
            'days' => $days,
            'windows' => [7, 14, 30],
            'readings' => $readings,
            'summary' => $this->stats->summary($member, $from),
            'chart' => $this->stats->chart($member, $from, intdiv($timezone->getOffset(now()), 60)),
            'timezone' => $timezone,
            'defaultTime' => now($timezone)->format('Y-m-d\TH:i'),
            'contexts' => GlucoseLevel::CONTEXTS,
        ]);
    }

    public function store(GlucoseRequest $request, Member $member): RedirectResponse
    {
        $this->open($member);
        $this->authorize('create', [GlucoseReading::class, $member]);

        $reading = new GlucoseReading($request->readingData());
        $reading->member_id = $member->id;
        $reading->entered_by = $request->user()->id;
        $reading->save();

        return redirect()
            ->route('diabetes.glucose', $member)
            ->with('success', $this->savedMessage($reading, $member))
            ->with('warning', $this->safetyNote($reading));
    }

    public function edit(GlucoseReading $reading): View
    {
        $this->authorize('update', $reading);

        $member = $reading->member->loadMissing('device');
        $this->open($member);
        $timezone = $this->today->timezoneFor($member->device);

        return view('family.glucose.edit', [
            'reading' => $reading,
            'member' => $member,
            'device' => $member->device,
            'contexts' => GlucoseLevel::CONTEXTS,
            'measuredAt' => $reading->measured_at->copy()->setTimezone($timezone)->format('Y-m-d\TH:i'),
        ]);
    }

    public function update(GlucoseRequest $request, GlucoseReading $reading): RedirectResponse
    {
        $this->authorize('update', $reading);

        $member = $reading->member;
        $this->open($member);

        $reading->update($request->readingData());

        return redirect()
            ->route('diabetes.glucose', $member)
            ->with('success', 'The reading was saved.')
            ->with('warning', $this->safetyNote($reading));
    }

    public function destroy(GlucoseReading $reading): RedirectResponse
    {
        $this->authorize('delete', $reading);

        $member = $reading->member;
        $reading->delete();

        return redirect()->route('diabetes.glucose', $member)->with('success', 'The reading was deleted.');
    }

    /**
     * CSV of the readings in the chosen window (same window as the page).
     */
    public function export(Request $request, Member $member): StreamedResponse
    {
        $this->open($member);

        $days = $this->days($request);
        $timezone = $this->today->timezoneFor($member->device);
        $query = $this->stats->window($member, now()->subDays($days))->with('enteredBy')->orderByDesc('measured_at')->orderByDesc('id');
        $name = preg_replace('/[^A-Za-z0-9]+/', '-', $member->name) ?: 'member';

        return response()->streamDownload(function () use ($query, $member, $timezone) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // byte order mark so Excel shows every language correctly

            fputcsv($out, ['Date', 'Time', 'Glucose (mg/dL)', 'Result', 'When measured', 'Note', 'Entered by']);

            foreach ($query->lazy(500) as $reading) {
                $local = $reading->measured_at->copy()->setTimezone($timezone);

                fputcsv($out, [
                    $local->format('Y-m-d'),
                    $local->format('H:i'),
                    $reading->value_mgdl,
                    GlucoseLevel::present($reading->level($member))['text'],
                    GlucoseLevel::context($reading->context),
                    Csv::safe($reading->note),
                    Csv::safe($reading->enteredBy?->name),
                ]);
            }

            fclose($out);
        }, "smartmms-glucose-{$name}-last-{$days}-days.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    private function open(Member $member): void
    {
        $this->authorize('view', $member);

        abort_unless($member->isDiabetic(), 404);
    }

    private function days(Request $request): int
    {
        $days = $request->integer('days', 7);

        return in_array($days, self::WINDOWS, true) ? $days : 7;
    }

    private function savedMessage(GlucoseReading $reading, Member $member): string
    {
        $level = GlucoseLevel::present($reading->level($member))['text'];

        return "Saved: {$reading->value_mgdl} mg/dL ({$level}).";
    }

    private function safetyNote(GlucoseReading $reading): ?string
    {
        if ($reading->value_mgdl < self::VERY_LOW || $reading->value_mgdl > self::VERY_HIGH) {
            return 'This number is far outside the usual range. If the person feels unwell, call their doctor or the emergency number.';
        }

        return null;
    }
}
