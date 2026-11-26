@extends('layouts.app')

@section('title', 'Add dose times')
@section('header_sub', $medicine->label())

@section('content')
    @php
        $hasOld = session()->hasOldInput();
    @endphp

    <form method="POST" action="{{ route('schedules.store', $medicine) }}" class="mx-auto max-w-2xl space-y-6" novalidate>
        @csrf

        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">At what times?</h2>
            <div class="mt-3">
                @include('family.medicines.partials.times', ['times' => old('times', [])])
            </div>
        </section>

        <section class="space-y-5 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">Days and dose</h2>
            @include('family.medicines.partials.days', ['days' => $hasOld ? old('days', []) : [0, 1, 2, 3, 4, 5, 6]])
            @include('family.medicines.partials.dose', ['insulin' => $medicine->isInsulin(), 'schedule' => null])
        </section>

        <div class="flex flex-wrap gap-3">
            <x-btn type="submit" variant="success" class="!px-8 !py-4 !text-lg">Save times</x-btn>
            <x-btn :href="route('medicines.edit', $medicine)" variant="ghost" class="!py-4">Cancel</x-btn>
        </div>
    </form>

    @include('family.medicines.partials.scripts')
@endsection
