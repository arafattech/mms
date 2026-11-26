@extends('layouts.app')

@section('title', 'History')
@section('header_sub', 'What was taken and missed')

@section('content')
    @php
        $statusOptions = ['confirmed' => 'Taken', 'missed' => 'Missed', 'snoozed' => 'Snoozed', 'pending' => 'Waiting'];
        $exportQuery = array_filter([
            'member' => $filters['member'],
            'from' => $filters['from'],
            'to' => $filters['to'],
            'status' => $filters['status'],
        ]);
    @endphp

    <form method="GET" action="{{ route('history.index') }}" class="mb-5 grid gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
        <div>
            <label for="member" class="mb-1 block text-sm font-semibold">Who</label>
            <select id="member" name="member" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-base">
                <option value="">Everyone</option>
                @foreach ($members as $person)
                    <option value="{{ $person->id }}" @selected($filters['member'] === $person->id)>{{ $person->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="from" class="mb-1 block text-sm font-semibold">From</label>
            <input id="from" type="date" name="from" value="{{ $filters['from'] }}" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-base">
        </div>
        <div>
            <label for="to" class="mb-1 block text-sm font-semibold">To</label>
            <input id="to" type="date" name="to" value="{{ $filters['to'] }}" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-base">
        </div>
        <div>
            <label for="status" class="mb-1 block text-sm font-semibold">Status</label>
            <select id="status" name="status" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-base">
                <option value="">All</option>
                @foreach ($statusOptions as $value => $label)
                    <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <x-btn type="submit" class="flex-1">Show</x-btn>
            <x-btn :href="route('history.export', $exportQuery)" variant="secondary" title="Download as a spreadsheet">⬇ CSV</x-btn>
        </div>
    </form>

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-base font-medium text-red-800" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Summary --}}
    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
        <x-stat label="Taken" :value="$summary['confirmed']" tone="green" />
        <x-stat label="Missed" :value="$summary['missed']" :tone="$summary['missed'] > 0 ? 'red' : 'gray'" />
        <x-stat label="Waiting or snoozed" :value="$summary['pending'] + $summary['snoozed']" tone="gray" />
        <x-stat label="Taken on time" :value="$summary['rate'] === null ? '-' : $summary['rate'].'%'" tone="brand" :sub="$summary['total'].' doses'" />
    </div>

    @if ($logs->isEmpty())
        <div class="rounded-2xl bg-white p-8 text-center shadow-sm ring-1 ring-slate-200">
            <div class="text-5xl" aria-hidden="true">🕘</div>
            <h2 class="mt-3 text-xl font-bold text-brand">Nothing found</h2>
            <p class="mt-1 text-base text-slate-600">There are no doses for these filters. Try a longer time or choose Everyone.</p>
        </div>
    @else
        <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
            <table class="min-w-full text-left text-base">
                <thead class="bg-slate-50 text-sm text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-semibold">When</th>
                        <th class="px-4 py-3 font-semibold">Who</th>
                        <th class="px-4 py-3 font-semibold">Medicine</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($logs as $log)
                        @php
                            $timezone = app(\App\Services\TodayDoses::class)->timezoneFor($log->member->device);
                            $local = $log->scheduled_for->copy()->setTimezone($timezone);
                            $present = \App\Support\DoseStatus::present($log, $now);
                            $medicine = $log->schedule->medicine;
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3">
                                <div class="font-bold tabular-nums">{{ $local->format('H:i') }}</div>
                                <div class="text-sm text-slate-500">{{ $local->format('D, j M Y') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="mr-1 inline-block h-3 w-3 rounded-full align-middle" style="background-color: {{ $log->member->color }}"></span>{{ $log->member->name }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold">{{ $medicine->label() }}</div>
                                <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-600">
                                    <x-slot-chip :number="$medicine->slot" />
                                    <span>{{ $log->schedule->dose_text }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <x-chip :tone="$present['tone']">{{ $present['label'] }}</x-chip>
                                @if ($log->confirmed_at)
                                    <div class="mt-1 text-xs text-slate-500">at {{ $log->confirmed_at->copy()->setTimezone($timezone)->format('H:i') }}</div>
                                @endif
                                @if ($log->snooze_count > 0)
                                    <div class="mt-1 text-xs text-slate-500">snoozed {{ $log->snooze_count }}×</div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $logs->links() }}</div>
    @endif
@endsection
