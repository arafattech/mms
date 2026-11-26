<?php

namespace App\Http\Controllers\Family;

use App\Http\Controllers\Controller;
use App\Http\Requests\Family\HistoryFilterRequest;
use App\Models\Member;
use App\Services\HistoryReport;
use App\Services\TodayDoses;
use App\Support\Csv;
use App\Support\DoseStatus;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HistoryController extends Controller
{
    private const PER_PAGE = 25;

    public function index(HistoryFilterRequest $request, HistoryReport $report): View
    {
        $this->authorize('viewAny', Member::class);

        $members = $report->members($request->user()->family);
        $filters = $request->filters($report, $members);
        $query = $report->query($members, $filters);

        $logs = (clone $query)
            ->orderByDesc('scheduled_for')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('family.history.index', [
            'members' => $members,
            'filters' => $filters,
            'summary' => $report->summary($query),
            'logs' => $logs,
            'now' => now(),
        ]);
    }

    /**
     * CSV download with the same filters as the page. Written in chunks, so a long history uses little memory.
     */
    public function export(HistoryFilterRequest $request, HistoryReport $report, TodayDoses $today): StreamedResponse
    {
        $this->authorize('viewAny', Member::class);

        $members = $report->members($request->user()->family);
        $filters = $request->filters($report, $members);
        $query = $report->query($members, $filters)->orderByDesc('scheduled_for')->orderByDesc('id');

        $filename = "smartmms-history-{$filters['from']}_to_{$filters['to']}.csv";
        $now = now();

        return response()->streamDownload(function () use ($query, $today, $now) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 byte order mark: Excel then shows Bangla and other letters correctly

            fputcsv($out, ['Date', 'Time', 'Member', 'Medicine', 'Strength', 'Compartment', 'Dose', 'Status', 'Taken at', 'Snoozes']);

            foreach ($query->lazy(500) as $log) {
                $timezone = $today->timezoneFor($log->member->device);
                $local = $log->scheduled_for->copy()->setTimezone($timezone);
                $medicine = $log->schedule->medicine;

                fputcsv($out, [
                    $local->format('Y-m-d'),
                    $local->format('H:i'),
                    Csv::safe($log->member->name),
                    Csv::safe($medicine->name),
                    Csv::safe($medicine->strength),
                    $medicine->slot ?? '',
                    Csv::safe($log->schedule->dose_text),
                    ltrim(preg_replace('/^[^A-Za-z]+/', '', DoseStatus::present($log, $now)['label'])),
                    $log->confirmed_at?->copy()->setTimezone($timezone)->format('Y-m-d H:i') ?? '',
                    $log->snooze_count,
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }
}
