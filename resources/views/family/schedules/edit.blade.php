@extends('layouts.app')

@section('title', 'Edit dose time')
@section('header_sub', $schedule->medicine->label())

@section('content')
    @php
        $medicine = $schedule->medicine;
        $hasOld = session()->hasOldInput();
    @endphp

    <form method="POST" action="{{ route('schedules.update', $schedule) }}" class="mx-auto max-w-2xl space-y-6" novalidate>
        @csrf
        @method('PUT')

        <section class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">Time</h2>
            <x-field label="At what time?" name="time" type="time" :value="$schedule->timeHm()" required />
        </section>

        <section class="space-y-5 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">Days and dose</h2>
            @include('family.medicines.partials.days', ['days' => $hasOld ? old('days', []) : $schedule->days()])
            @include('family.medicines.partials.dose', ['insulin' => $medicine->isInsulin(), 'schedule' => $schedule])
        </section>

        <div class="flex flex-wrap gap-3">
            <x-btn type="submit" class="!px-8 !py-4 !text-lg">Save</x-btn>
            <x-btn :href="route('medicines.edit', $medicine)" variant="ghost" class="!py-4">Cancel</x-btn>
        </div>
    </form>

    @include('family.medicines.partials.scripts')
@endsection
