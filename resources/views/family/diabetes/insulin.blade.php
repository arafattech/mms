@extends('layouts.app')

@section('title', $member->name.' · Insulin schedule')
@section('header_sub', 'Insulin only')

@section('content')
    @include('family.diabetes.partials.nav', ['active' => 'insulin'])

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-base text-slate-600">Every insulin of {{ $member->name }} with its times. Tablets are on the Medicines page.</p>
        <x-btn :href="route('medicines.create', ['member' => $member->id])" size="sm">➕ Add insulin</x-btn>
    </div>

    <div class="space-y-4">
        @forelse ($medicines as $medicine)
            <article class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 {{ $medicine->active ? '' : 'opacity-75' }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-bold leading-tight">{{ $medicine->label() }}</h2>
                        <div class="mt-1 flex flex-wrap items-center gap-2">
                            <x-slot-chip :number="$medicine->slot" />
                            @if ($medicine->insulin_type)<x-chip tone="amber">{{ $medicine->insulin_type }} acting</x-chip>@endif
                            @unless ($medicine->active)<x-chip tone="gray">Switched off</x-chip>@endunless
                        </div>
                    </div>
                    <x-btn :href="route('medicines.edit', $medicine)" variant="secondary" size="sm">Edit</x-btn>
                </div>

                <ul class="mt-3 divide-y divide-slate-100">
                    @forelse ($medicine->schedules as $schedule)
                        <li class="flex flex-wrap items-center gap-x-4 gap-y-1 py-2 {{ $schedule->enabled && $medicine->active ? '' : 'text-slate-400' }}">
                            <span class="w-16 text-lg font-bold tabular-nums">{{ $schedule->timeHm() }}</span>
                            <span class="text-lg font-semibold">{{ rtrim(rtrim(number_format((float) $schedule->insulin_units, 1, '.', ''), '0'), '.') }} units</span>
                            <span class="text-base">{{ $schedule->daysLabel() }}</span>
                            @if ($schedule->meal_relation !== 'any')
                                <x-chip tone="gray">{{ $schedule->meal_relation === 'before_meal' ? 'before meal' : 'after meal' }}</x-chip>
                            @endif
                            @unless ($schedule->enabled)<x-chip tone="gray">off</x-chip>@endunless
                        </li>
                    @empty
                        <li class="py-2 text-base text-slate-500">No dose times yet.</li>
                    @endforelse
                </ul>
            </article>
        @empty
            <div class="rounded-2xl bg-white p-8 text-center shadow-sm ring-1 ring-slate-200">
                <div class="text-5xl" aria-hidden="true">💉</div>
                <h2 class="mt-3 text-xl font-bold text-brand">No insulin yet</h2>
                <p class="mt-1 text-base text-slate-600">Add the insulin your doctor prescribed. The box then reminds with a fast blinking light.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">
        @include('family.diabetes.partials.storage', ['device' => $device])
    </div>
@endsection
