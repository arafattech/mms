@extends('layouts.app')

@section('title', $member->name.' · Diabetes')
@section('header_sub', $todayText)

@section('content')
    @include('family.diabetes.partials.nav', ['active' => 'overview'])

    @php
        $present = $latest ? \App\Support\GlucoseLevel::present($latest->level($member)) : null;
    @endphp

    <div class="grid gap-5 lg:grid-cols-2">
        {{-- Latest glucose --}}
        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">🩸 Latest glucose</h2>

            @if ($latest)
                <div class="mt-2 flex flex-wrap items-end gap-3">
                    <span class="text-5xl font-extrabold">{{ $latest->value_mgdl }}</span>
                    <span class="pb-1 text-lg text-slate-500">mg/dL</span>
                    <x-chip :tone="$present['tone']" class="mb-2 !text-sm">{{ $present['label'] }}</x-chip>
                </div>
                <div class="text-base text-slate-600">
                    {{ \App\Support\GlucoseLevel::context($latest->context) }} · {{ $latest->measured_at->diffForHumans() }}
                </div>
                <div class="mt-1 text-sm text-slate-500">Target range: {{ $member->glucose_low }} to {{ $member->glucose_high }} mg/dL</div>
            @else
                <p class="mt-2 text-base text-slate-600">No reading yet. Add the first one below.</p>
            @endif

            <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-slate-100 pt-4 text-center sm:grid-cols-4">
                <div>
                    <dd class="text-2xl font-extrabold">{{ $week['average'] ?? '-' }}</dd>
                    <dt class="text-sm text-slate-500">7-day average</dt>
                </div>
                <div>
                    <dd class="text-2xl font-extrabold {{ ($week['in_range_percent'] ?? 0) >= 70 ? 'text-green-700' : 'text-amber-700' }}">{{ $week['in_range_percent'] === null ? '-' : $week['in_range_percent'].'%' }}</dd>
                    <dt class="text-sm text-slate-500">In range</dt>
                </div>
                <div>
                    <dd class="text-2xl font-extrabold">{{ $week['count'] }}</dd>
                    <dt class="text-sm text-slate-500">readings</dt>
                </div>
                <div>
                    <dd class="text-2xl font-extrabold"><span class="text-red-700">{{ $week['low'] }}</span> / <span class="text-amber-700">{{ $week['high'] }}</span></dd>
                    <dt class="text-sm text-slate-500">low / high</dt>
                </div>
            </dl>
            <p class="mt-3 text-xs text-slate-500">In range = the share of readings between {{ $member->glucose_low }} and {{ $member->glucose_high }} mg/dL.</p>

            <x-btn :href="route('diabetes.glucose', $member)" variant="secondary" size="sm" class="mt-3">See the log and chart</x-btn>
        </section>

        {{-- Quick add --}}
        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">➕ Add a reading</h2>
            <form method="POST" action="{{ route('diabetes.glucose.store', $member) }}" class="mt-3" novalidate>
                @csrf
                @include('family.glucose.partials.form', ['reading' => null, 'measuredAt' => old('measured_at', $defaultTime)])
                <x-btn type="submit" class="mt-4 !px-8 !py-3 !text-lg">Save reading</x-btn>
            </form>
        </section>
    </div>

    {{-- Today's doses --}}
    <section class="mt-6">
        <h2 class="mb-3 text-xl font-bold text-brand">Today's medicines</h2>

        <div class="grid gap-5 md:grid-cols-2">
            @foreach ([
                ['💉 Insulin', $insulinDoses, 'No insulin today.'],
                ['💊 Tablets and other', $otherDoses, 'No tablets or other medicine today.'],
            ] as [$title, $doses, $emptyText])
                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <h3 class="text-lg font-bold">{{ $title }}</h3>

                    <ul class="mt-2 divide-y divide-slate-100">
                        @forelse ($doses as $dose)
                            @php
                                $medicine = $dose['medicine'];
                                $schedule = $dose['schedule'];
                            @endphp
                            <li class="flex items-start gap-3 py-3">
                                <div class="w-14 shrink-0 text-lg font-bold tabular-nums">{{ $dose['time'] }}</div>
                                <div class="min-w-0 flex-1">
                                    <div class="text-base font-semibold">{{ $medicine->label() }}</div>
                                    <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-600">
                                        <x-slot-chip :number="$medicine->slot" />
                                        @if ($medicine->isInsulin())
                                            <span class="font-semibold text-slate-800">{{ rtrim(rtrim(number_format((float) $schedule->insulin_units, 1, '.', ''), '0'), '.') }} units</span>
                                            @if ($medicine->insulin_type)<x-chip tone="amber">{{ $medicine->insulin_type }}</x-chip>@endif
                                        @else
                                            <span>{{ $schedule->dose_text }}</span>
                                        @endif
                                        @if ($schedule->meal_relation === 'before_meal')<x-chip tone="gray">before meal</x-chip>@endif
                                        @if ($schedule->meal_relation === 'after_meal')<x-chip tone="gray">after meal</x-chip>@endif
                                    </div>
                                </div>
                                <x-chip :tone="$dose['tone']">{{ $dose['label'] }}</x-chip>
                            </li>
                        @empty
                            <li class="py-4 text-base text-slate-500">{{ $emptyText }}</li>
                        @endforelse
                    </ul>
                </div>
            @endforeach
        </div>
    </section>

    <div class="mt-6">
        @include('family.diabetes.partials.storage', ['device' => $device])
    </div>
@endsection
