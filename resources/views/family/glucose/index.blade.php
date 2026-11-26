@extends('layouts.app')

@section('title', $member->name.' · Glucose log')
@section('header_sub', 'Readings and chart')

@section('content')
    @include('family.diabetes.partials.nav', ['active' => 'glucose', 'members' => collect([$member])])

    {{-- Add --}}
    <section class="mb-5 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
        <h2 class="text-lg font-bold text-brand">➕ Add a reading</h2>
        <form method="POST" action="{{ route('diabetes.glucose.store', $member) }}" class="mt-3" novalidate>
            @csrf
            @include('family.glucose.partials.form', ['reading' => null, 'measuredAt' => old('measured_at', $defaultTime)])
            <x-btn type="submit" class="mt-4 !px-8 !py-3 !text-lg">Save reading</x-btn>
        </form>
    </section>

    {{-- Window --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex gap-2" role="group" aria-label="Time window">
            @foreach ($windows as $window)
                <a href="{{ route('diabetes.glucose', ['member' => $member, 'days' => $window]) }}"
                   class="rounded-full px-4 py-2 text-base font-semibold {{ $days === $window ? 'bg-brand text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50' }}">{{ $window }} days</a>
            @endforeach
        </div>
        <x-btn :href="route('diabetes.glucose.export', ['member' => $member, 'days' => $days])" variant="secondary" size="sm">⬇ CSV</x-btn>
    </div>

    {{-- Numbers for the window --}}
    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
        <x-stat label="Average" :value="$summary['average'] ?? '-'" :sub="$summary['count'] > 0 ? 'mg/dL' : null" />
        <x-stat label="In range" :value="$summary['in_range_percent'] === null ? '-' : $summary['in_range_percent'].'%'"
                :tone="($summary['in_range_percent'] ?? 0) >= 70 ? 'green' : 'amber'" :sub="$member->glucose_low.' to '.$member->glucose_high" />
        <x-stat label="Readings" :value="$summary['count']" tone="gray" :sub="$summary['count'] > 0 ? 'lowest '.$summary['lowest'].' · highest '.$summary['highest'] : null" />
        <x-stat label="Low / High" :value="$summary['low'].' / '.$summary['high']" :tone="($summary['low'] + $summary['high']) > 0 ? 'amber' : 'green'" sub="outside the target" />
    </div>

    {{-- Chart --}}
    <section class="mb-5 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
        <h2 class="mb-2 text-lg font-bold text-brand">Chart, last {{ $days }} days</h2>

        @if (count($chart['points']) === 0)
            <p class="rounded-xl bg-slate-50 p-6 text-center text-base text-slate-500">No readings in the last {{ $days }} days.</p>
        @else
            <div class="relative h-72 sm:h-80">
                <canvas id="glucoseChart" role="img" aria-label="Glucose readings over the last {{ $days }} days with the target range shaded"></canvas>
            </div>
            <p class="mt-2 text-sm text-slate-500">
                The green band is the target range ({{ $member->glucose_low }} to {{ $member->glucose_high }} mg/dL).
                <span class="text-red-700">Red</span> dots are low, <span class="text-amber-600">orange</span> dots are high, <span class="text-green-700">green</span> dots are in range.
            </p>
        @endif
    </section>

    {{-- Log --}}
    <section>
        <h2 class="mb-2 text-lg font-bold text-brand">Log</h2>

        @if ($readings->isEmpty())
            <div class="rounded-2xl bg-white p-8 text-center shadow-sm ring-1 ring-slate-200">
                <div class="text-5xl" aria-hidden="true">🩸</div>
                <p class="mt-2 text-base text-slate-600">No readings in this time. Add one above.</p>
            </div>
        @else
            <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
                <table class="min-w-full text-left text-base">
                    <thead class="bg-slate-50 text-sm text-slate-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">When</th>
                            <th class="px-4 py-3 font-semibold">Glucose</th>
                            <th class="hidden px-4 py-3 font-semibold sm:table-cell">Note</th>
                            <th class="px-4 py-3 font-semibold"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($readings as $reading)
                            @php
                                $present = \App\Support\GlucoseLevel::present($reading->level($member));
                                $local = $reading->measured_at->copy()->setTimezone($timezone);
                            @endphp
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <div class="font-bold tabular-nums">{{ $local->format('H:i') }}</div>
                                    <div class="text-sm text-slate-500">{{ $local->format('D, j M Y') }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xl font-extrabold">{{ $reading->value_mgdl }}</span>
                                        <x-chip :tone="$present['tone']">{{ $present['label'] }}</x-chip>
                                    </div>
                                    <div class="text-sm text-slate-500">{{ \App\Support\GlucoseLevel::context($reading->context) }}</div>
                                </td>
                                <td class="hidden px-4 py-3 text-sm text-slate-600 sm:table-cell">
                                    {{ $reading->note }}
                                    @if ($reading->enteredBy)<div class="text-xs text-slate-400">by {{ $reading->enteredBy->name }}</div>@endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="flex justify-end gap-2">
                                        <x-btn :href="route('glucose.edit', $reading)" variant="secondary" size="sm">Edit</x-btn>
                                        <form method="POST" action="{{ route('glucose.destroy', $reading) }}"
                                              onsubmit="return confirm('Delete the reading of {{ $reading->value_mgdl }} mg/dL?')">
                                            @csrf
                                            @method('DELETE')
                                            <x-btn type="submit" variant="danger" size="sm">Delete</x-btn>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $readings->links() }}</div>
        @endif
    </section>
@endsection

@if (count($chart['points']) > 0)
    @push('scripts')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
        <script>
            (function () {
                var data = @json($chart);
                var canvas = document.getElementById('glucoseChart');
                if (!canvas || !window.Chart) { return; }

                var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                var COLORS = { low: '#dc2626', high: '#f59e0b', in_range: '#16a34a' };

                // x values are already shifted to the box's local time, so the UTC getters show local time.
                function day(value) { var d = new Date(value); return d.getUTCDate() + ' ' + MONTHS[d.getUTCMonth()]; }
                function pad(n) { return (n < 10 ? '0' : '') + n; }
                function dayTime(value) { var d = new Date(value); return day(value) + ', ' + pad(d.getUTCHours()) + ':' + pad(d.getUTCMinutes()); }

                var values = data.points.map(function (p) { return p.y; });
                var top = Math.max(data.high + 30, Math.max.apply(null, values) + 20);
                var bottom = Math.max(0, Math.min(data.low - 30, Math.min.apply(null, values) - 20));

                new Chart(canvas, {
                    type: 'line',
                    data: {
                        datasets: [
                            {
                                label: 'Low target',
                                data: [{ x: data.from, y: data.low }, { x: data.to, y: data.low }],
                                borderColor: 'rgba(22, 163, 74, 0.55)', borderDash: [6, 4], borderWidth: 1.5, pointRadius: 0, fill: false
                            },
                            {
                                label: 'Target range',
                                data: [{ x: data.from, y: data.high }, { x: data.to, y: data.high }],
                                borderColor: 'rgba(22, 163, 74, 0.55)', borderDash: [6, 4], borderWidth: 1.5, pointRadius: 0,
                                backgroundColor: 'rgba(34, 197, 94, 0.14)', fill: '-1'
                            },
                            {
                                label: 'Glucose',
                                data: data.points,
                                borderColor: '#006699', backgroundColor: '#006699', borderWidth: 2, tension: 0.2,
                                pointRadius: 5, pointHoverRadius: 7,
                                pointBackgroundColor: data.points.map(function (p) { return COLORS[p.level]; }),
                                pointBorderColor: '#ffffff', pointBorderWidth: 1.5
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'nearest', intersect: true },
                        parsing: false,
                        scales: {
                            x: {
                                type: 'linear', min: data.from, max: data.to,
                                ticks: { maxTicksLimit: 7, callback: function (v) { return day(v); } },
                                grid: { display: false }
                            },
                            y: { min: bottom, max: top, title: { display: true, text: 'mg/dL' } }
                        },
                        plugins: {
                            legend: {
                                labels: { filter: function (item) { return item.text !== 'Low target'; } }
                            },
                            tooltip: {
                                filter: function (item) { return item.datasetIndex === 2; },
                                callbacks: {
                                    title: function (items) { return dayTime(items[0].raw.x); },
                                    label: function (item) { return item.raw.y + ' mg/dL'; },
                                    afterLabel: function (item) { return item.raw.context; }
                                }
                            }
                        }
                    }
                });
            })();
        </script>
    @endpush
@endif
