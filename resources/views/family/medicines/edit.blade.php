@extends('layouts.app')

@section('title', 'Edit '.$medicine->name)
@section('header_sub', $member->name)

@section('content')
    @php
        $hasOld = session()->hasOldInput();
        $selectedSlot = $hasOld ? old('slot') : $medicine->slot;
        $noSlotChosen = $selectedSlot === null;
    @endphp

    <div class="mx-auto max-w-2xl space-y-6">
        {{-- The medicine --}}
        <form method="POST" action="{{ route('medicines.update', $medicine) }}" class="space-y-6" novalidate>
            @csrf
            @method('PUT')

            <section class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-bold text-brand">The medicine</h2>
                    <div class="flex gap-2">
                        @if ($medicine->isInsulin())<x-chip tone="amber">💉 Insulin</x-chip>@else<x-chip tone="gray">💊 Tablet or other</x-chip>@endif
                        @unless ($medicine->active)<x-chip tone="gray">Switched off</x-chip>@endunless
                    </div>
                </div>

                <x-field label="Name of the medicine" name="name" :value="$medicine->name" required autocomplete="off" />
                <x-field label="Strength (optional)" name="strength" :value="$medicine->strength" autocomplete="off" />

                @if ($medicine->isInsulin())
                    <x-field label="Type of insulin" name="insulin_type" as="select" :value="$medicine->insulin_type" blank="Choose..."
                             :options="['rapid' => 'Rapid acting', 'short' => 'Short acting', 'intermediate' => 'Intermediate acting', 'long' => 'Long acting', 'mixed' => 'Mixed']" />
                @endif

                <x-field label="Notes (optional)" name="instructions" as="textarea" rows="2" :value="$medicine->instructions" />
            </section>

            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <h2 class="text-lg font-bold text-brand">Compartment</h2>
                <p class="mb-3 text-base text-slate-600">Grey compartments hold another medicine.</p>

                <x-slot-grid :member="$member" :device="$device" :contents="$contents" :selected="$selectedSlot" :none="$noSlotChosen" :active="true" />

                @error('slot')<p class="mt-3 text-base font-semibold text-red-700">{{ $message }}</p>@enderror
            </section>

            <div class="flex flex-wrap gap-3">
                <x-btn type="submit" class="!px-8 !py-4 !text-lg">Save medicine</x-btn>
                <x-btn :href="route('medicines.index', ['member' => $member->id])" variant="ghost" class="!py-4">Back</x-btn>
            </div>
        </form>

        {{-- Its dose times --}}
        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-bold text-brand">Dose times</h2>
                <x-btn :href="route('schedules.create', $medicine)" variant="secondary" size="sm">+ Add times</x-btn>
            </div>

            <ul class="mt-3 divide-y divide-slate-100">
                @forelse ($medicine->schedules as $schedule)
                    <li class="py-3">
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 {{ $schedule->enabled ? '' : 'text-slate-400' }}">
                            <span class="w-16 text-lg font-bold tabular-nums">{{ $schedule->timeHm() }}</span>
                            <span class="text-base">{{ $schedule->daysLabel() }}</span>
                            <span class="text-base">{{ $schedule->dose_text }}</span>
                            @if ($schedule->meal_relation !== 'any')
                                <x-chip tone="gray">{{ $schedule->meal_relation === 'before_meal' ? 'before meal' : 'after meal' }}</x-chip>
                            @endif
                            @unless ($schedule->enabled)<x-chip tone="gray">off</x-chip>@endunless
                        </div>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <x-btn :href="route('schedules.edit', $schedule)" variant="secondary" size="sm">Edit</x-btn>
                            <form method="POST" action="{{ route('schedules.toggle', $schedule) }}">
                                @csrf
                                @method('PATCH')
                                <x-btn type="submit" :variant="$schedule->enabled ? 'warning' : 'success'" size="sm">{{ $schedule->enabled ? 'Switch off' : 'Switch on' }}</x-btn>
                            </form>
                            <form method="POST" action="{{ route('schedules.destroy', $schedule) }}"
                                  onsubmit="return confirm('Delete the {{ $schedule->timeHm() }} dose time and its history? Tip: Switch off keeps the history.')">
                                @csrf
                                @method('DELETE')
                                <x-btn type="submit" variant="danger" size="sm">Delete</x-btn>
                            </form>
                        </div>
                    </li>
                @empty
                    <li class="py-3 text-base text-slate-500">No dose times yet. Add the first one.</li>
                @endforelse
            </ul>
        </section>

        {{-- Switch off / delete --}}
        <section class="rounded-2xl border border-red-200 bg-red-50 p-5">
            <h2 class="text-lg font-bold text-red-800">Stop this medicine</h2>
            <p class="mt-1 text-sm text-red-800">
                <strong>Switch off</strong> keeps everything but the box stops reminding.
                <strong>Delete</strong> removes the medicine with all its dose times and history for good.
            </p>
            <div class="mt-3 flex flex-wrap gap-2">
                <form method="POST" action="{{ route('medicines.toggle', $medicine) }}">
                    @csrf
                    @method('PATCH')
                    <x-btn type="submit" :variant="$medicine->active ? 'warning' : 'success'">{{ $medicine->active ? 'Switch off' : 'Switch on' }}</x-btn>
                </form>
                <form method="POST" action="{{ route('medicines.destroy', $medicine) }}"
                      onsubmit="return confirm('Delete {{ e($medicine->name) }} for good, with all its dose times and history? You cannot undo this. Switch off keeps the history.')">
                    @csrf
                    @method('DELETE')
                    <x-btn type="submit" variant="danger">Delete for good</x-btn>
                </form>
            </div>
        </section>
    </div>
@endsection
