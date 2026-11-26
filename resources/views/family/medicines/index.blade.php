@extends('layouts.app')

@section('title', 'Medicines & times')
@section('header_sub', $member->name)

@section('content')
    @php
        $dayNames = \App\Models\Schedule::DAY_NAMES;
    @endphp

    {{-- Who --}}
    <div class="mb-5 flex flex-wrap gap-2">
        @foreach ($members as $person)
            <a href="{{ route('medicines.index', ['member' => $person->id]) }}"
               class="flex items-center gap-2 rounded-full px-4 py-2 text-base font-semibold {{ $person->id === $member->id ? 'bg-brand text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50' }}">
                <span class="h-3 w-3 rounded-full ring-2 ring-white" style="background-color: {{ $person->color }}"></span>{{ $person->name }}
            </a>
        @endforeach
    </div>

    <div class="mb-5 grid gap-4 md:grid-cols-2">
        {{-- The box --}}
        <section class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            @if ($device)
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="text-sm text-slate-500">{{ $member->name }}'s box</div>
                        <div class="text-lg font-bold">{{ $device->serial }} <span class="text-base font-medium text-slate-500">· {{ $device->slot_count }} compartments</span></div>
                    </div>
                    <x-box-status :device="$device" />
                </div>
                <form method="POST" action="{{ route('boxes.test', $device) }}" class="mt-3">
                    @csrf
                    <x-btn type="submit" variant="secondary">🔔 Test box</x-btn>
                    <span class="ml-2 text-sm text-slate-500">The box beeps and chases its lights within {{ $device->sync_interval_sec }} seconds.</span>
                </form>
                @if ($device->pending_command === 'test')
                    <x-chip tone="blue" class="mt-2">Test is waiting for the box</x-chip>
                @endif
            @else
                <div class="text-base text-slate-700">{{ $member->name }} has no box yet.</div>
                <x-btn :href="route('members.edit', $member)" variant="secondary" size="sm" class="mt-2">Give a box</x-btn>
            @endif
        </section>

        <section class="flex items-center rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <x-btn :href="route('medicines.create', ['member' => $member->id])" class="w-full !py-4 !text-lg">➕ Add medicine for {{ $member->name }}</x-btn>
        </section>
    </div>

    {{-- Medicines --}}
    <div class="space-y-4">
        @forelse ($medicines as $medicine)
            <article class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 {{ $medicine->active ? '' : 'opacity-75' }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-bold leading-tight">{{ $medicine->label() }}</h2>
                        <div class="mt-1 flex flex-wrap items-center gap-2">
                            <x-slot-chip :number="$medicine->slot" />
                            @if ($medicine->isInsulin())
                                <x-chip tone="amber">Insulin{{ $medicine->insulin_type ? ' · '.$medicine->insulin_type : '' }}</x-chip>
                            @endif
                            @unless ($medicine->active)
                                <x-chip tone="gray">Switched off</x-chip>
                            @endunless
                        </div>
                        @if ($medicine->instructions)
                            <p class="mt-1 text-sm text-slate-500">{{ $medicine->instructions }}</p>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <x-btn :href="route('medicines.edit', $medicine)" variant="secondary" size="sm">Edit</x-btn>
                        <form method="POST" action="{{ route('medicines.toggle', $medicine) }}">
                            @csrf
                            @method('PATCH')
                            <x-btn type="submit" :variant="$medicine->active ? 'warning' : 'success'" size="sm">{{ $medicine->active ? 'Switch off' : 'Switch on' }}</x-btn>
                        </form>
                    </div>
                </div>

                <ul class="mt-3 divide-y divide-slate-100">
                    @forelse ($medicine->schedules as $schedule)
                        <li class="flex flex-wrap items-center gap-x-4 gap-y-1 py-2 {{ $schedule->enabled && $medicine->active ? '' : 'text-slate-400' }}">
                            <span class="w-16 text-lg font-bold tabular-nums">{{ $schedule->timeHm() }}</span>
                            <span class="text-base">{{ $schedule->daysLabel() }}</span>
                            <span class="text-base">{{ $schedule->dose_text }}</span>
                            @if ($schedule->meal_relation !== 'any')
                                <x-chip tone="gray">{{ $schedule->meal_relation === 'before_meal' ? 'before meal' : 'after meal' }}</x-chip>
                            @endif
                            @unless ($schedule->enabled)
                                <x-chip tone="gray">off</x-chip>
                            @endunless
                        </li>
                    @empty
                        <li class="py-2 text-base text-slate-500">No dose times yet.</li>
                    @endforelse
                </ul>
            </article>
        @empty
            <div class="rounded-2xl bg-white p-8 text-center shadow-sm ring-1 ring-slate-200">
                <div class="text-5xl" aria-hidden="true">💊</div>
                <h2 class="mt-3 text-xl font-bold text-brand">No medicines for {{ $member->name }} yet</h2>
                <p class="mt-1 text-base text-slate-600">Add the first medicine. It only takes a minute.</p>
            </div>
        @endforelse
    </div>

    {{-- Week --}}
    <section class="mt-8">
        <h2 class="mb-2 text-xl font-bold text-brand">The week at a glance</h2>

        @if (count($timetable) === 0)
            <p class="rounded-2xl bg-white p-5 text-base text-slate-500 shadow-sm ring-1 ring-slate-200">Nothing is planned yet.</p>
        @else
            <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500">
                        <tr>
                            <th class="px-3 py-2 font-semibold">Time</th>
                            @foreach ($dayNames as $name)
                                <th class="px-3 py-2 text-center font-semibold">{{ $name }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($timetable as $row)
                            <tr>
                                <td class="px-3 py-2 text-base font-bold tabular-nums">{{ $row['time'] }}</td>
                                @foreach ($dayNames as $number => $name)
                                    <td class="px-2 py-2 text-center align-top">
                                        @foreach ($row['days'][$number] as $schedule)
                                            <div class="mb-1 rounded-lg bg-sky-50 px-2 py-1 text-xs font-semibold leading-tight text-brand">
                                                {{ $schedule->medicine->name }}
                                                @if ($schedule->medicine->slot)
                                                    <span class="block font-normal text-slate-500">slot {{ $schedule->medicine->slot }}</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
