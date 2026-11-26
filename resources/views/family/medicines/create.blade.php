@extends('layouts.app')

@section('title', 'Add medicine')
@section('header_sub', 'Step by step')

@section('content')
    @php
        $hasOld = session()->hasOldInput();
        $wizardOff = $errors->any();
        $selectedSlot = $hasOld ? old('slot') : null;
        $noSlotChosen = $hasOld && $selectedSlot === null;
        $kind = old('kind', 'oral');
        $steps = ['Who', 'Medicine', 'Compartment', 'Times', 'Days & dose', 'Check'];
    @endphp

    <form id="wizard" method="POST" action="{{ route('medicines.store') }}" class="mx-auto max-w-2xl" novalidate data-wizard @if ($wizardOff) data-wizard-off @endif>
        @csrf

        @if ($wizardOff)
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-base font-medium text-red-800" role="alert">
                Please check the red messages below and press "Save medicine".
            </div>
        @else
            <ol class="mb-5 flex items-center justify-between gap-1" aria-label="Steps">
                @foreach ($steps as $index => $label)
                    <li class="flex flex-1 flex-col items-center gap-1 text-center">
                        <span data-step-dot class="flex h-9 w-9 items-center justify-center rounded-full text-base font-bold {{ $index === 0 ? 'bg-brand text-white' : 'bg-slate-200 text-slate-500' }}">{{ $index + 1 }}</span>
                        <span class="hidden text-xs font-medium text-slate-500 sm:block">{{ $label }}</span>
                    </li>
                @endforeach
            </ol>
        @endif

        <div class="space-y-6">
            {{-- 1. Who --}}
            <section data-step="1" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <h2 class="text-xl font-bold text-brand">1. Who is this medicine for?</h2>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    @foreach ($members as $member)
                        <label class="cursor-pointer">
                            <input type="radio" name="member_id" value="{{ $member->id }}" class="peer sr-only"
                                   data-name="{{ $member->name }}" data-has-box="{{ $member->device ? 1 : 0 }}"
                                   @checked($selectedMemberId === $member->id)>
                            <span class="flex items-center gap-3 rounded-2xl border-2 border-slate-300 bg-white p-4 transition hover:border-brand-light peer-checked:border-brand peer-checked:bg-sky-50 peer-checked:ring-2 peer-checked:ring-brand/40">
                                <span class="h-5 w-5 shrink-0 rounded-full" style="background-color: {{ $member->color }}" aria-hidden="true"></span>
                                <span>
                                    <span class="block text-lg font-bold leading-tight">{{ $member->name }}</span>
                                    <span class="block text-sm text-slate-500">
                                        {{ $member->relation ? ucfirst($member->relation) : 'Family member' }} ·
                                        {{ $member->device ? $member->device->serial.', '.$member->device->slot_count.' compartments' : 'no box yet' }}
                                    </span>
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('member_id')<p class="mt-2 text-base font-medium text-red-700">{{ $message }}</p>@enderror
                <p data-step-error class="mt-3 hidden text-base font-semibold text-red-700"></p>
                <div class="mt-5"><x-btn data-step-next class="w-full !py-4 !text-lg sm:w-auto">Next →</x-btn></div>
            </section>

            {{-- 2. What --}}
            <section data-step="2" class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <h2 class="text-xl font-bold text-brand">2. Which medicine?</h2>

                <x-field label="Name of the medicine" name="name" required placeholder="for example Metformin" autocomplete="off" />
                <x-field label="Strength (optional)" name="strength" placeholder="for example 500 mg" autocomplete="off" />

                <fieldset>
                    <legend class="mb-2 text-base font-semibold">What is it?</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="cursor-pointer">
                            <input type="radio" name="kind" value="oral" class="peer sr-only" @checked($kind !== 'insulin')>
                            <span class="block rounded-2xl border-2 border-slate-300 bg-white p-4 transition hover:border-brand-light peer-checked:border-brand peer-checked:bg-sky-50 peer-checked:ring-2 peer-checked:ring-brand/40">
                                <span class="block text-lg font-bold">💊 Tablet or other</span>
                                <span class="block text-sm text-slate-500">Tablet, capsule, syrup, drops ...</span>
                            </span>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="kind" value="insulin" class="peer sr-only" @checked($kind === 'insulin')>
                            <span class="block rounded-2xl border-2 border-slate-300 bg-white p-4 transition hover:border-brand-light peer-checked:border-brand peer-checked:bg-sky-50 peer-checked:ring-2 peer-checked:ring-brand/40">
                                <span class="block text-lg font-bold">💉 Insulin</span>
                                <span class="block text-sm text-slate-500">The box light blinks fast for insulin</span>
                            </span>
                        </label>
                    </div>
                    @error('kind')<p class="mt-1 text-base font-medium text-red-700">{{ $message }}</p>@enderror
                </fieldset>

                <div data-insulin-only class="{{ $kind === 'insulin' ? '' : 'hidden' }}">
                    <x-field label="Type of insulin" name="insulin_type" as="select" blank="Choose..."
                             :options="['rapid' => 'Rapid acting', 'short' => 'Short acting', 'intermediate' => 'Intermediate acting', 'long' => 'Long acting', 'mixed' => 'Mixed']"
                             hint="It is written on the insulin pen or bottle." />
                </div>

                <x-field label="Notes (optional)" name="instructions" as="textarea" rows="2" hint="For example: take with water." />

                <p data-step-error class="hidden text-base font-semibold text-red-700"></p>
                <div class="flex flex-wrap gap-3">
                    <x-btn data-step-back variant="ghost" class="!py-4">← Back</x-btn>
                    <x-btn data-step-next class="!px-8 !py-4 !text-lg">Next →</x-btn>
                </div>
            </section>

            {{-- 3. Compartment --}}
            <section data-step="3" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <h2 class="text-xl font-bold text-brand">3. Which compartment of the box?</h2>
                <p class="mb-3 text-base text-slate-600">Put the medicine in this compartment. Its light shows at dose time. Grey compartments are already in use.</p>

                <p data-grid-placeholder class="rounded-xl bg-slate-50 p-4 text-base text-slate-500 {{ $selectedMemberId ? 'hidden' : '' }}">Choose who the medicine is for first.</p>

                @foreach ($members as $member)
                    <x-slot-grid :member="$member" :device="$member->device" :contents="$contents[$member->id]"
                                 :selected="$selectedSlot" :none="$noSlotChosen" :active="$selectedMemberId === $member->id" />
                @endforeach

                @error('slot')<p class="mt-3 text-base font-semibold text-red-700">{{ $message }}</p>@enderror

                <p data-step-error class="mt-3 hidden text-base font-semibold text-red-700"></p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <x-btn data-step-back variant="ghost" class="!py-4">← Back</x-btn>
                    <x-btn data-step-next class="!px-8 !py-4 !text-lg">Next →</x-btn>
                </div>
            </section>

            {{-- 4. Times --}}
            <section data-step="4" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <h2 class="text-xl font-bold text-brand">4. At what times?</h2>
                <div class="mt-3">
                    @include('family.medicines.partials.times', ['times' => old('times', [])])
                </div>

                <p data-step-error class="mt-3 hidden text-base font-semibold text-red-700"></p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <x-btn data-step-back variant="ghost" class="!py-4">← Back</x-btn>
                    <x-btn data-step-next class="!px-8 !py-4 !text-lg">Next →</x-btn>
                </div>
            </section>

            {{-- 5. Days and dose --}}
            <section data-step="5" class="space-y-5 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <h2 class="text-xl font-bold text-brand">5. Which days and how much?</h2>

                @include('family.medicines.partials.days', ['days' => $hasOld ? old('days', []) : [0, 1, 2, 3, 4, 5, 6]])

                @include('family.medicines.partials.dose', ['insulin' => null, 'schedule' => null])

                <p data-step-error class="hidden text-base font-semibold text-red-700"></p>
                <div class="flex flex-wrap gap-3">
                    <x-btn data-step-back variant="ghost" class="!py-4">← Back</x-btn>
                    <x-btn data-step-next class="!px-8 !py-4 !text-lg">Next →</x-btn>
                </div>
            </section>

            {{-- 6. Check and save --}}
            <section data-step="6" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <h2 class="text-xl font-bold text-brand">6. Check and save</h2>

                <div class="mt-3 rounded-2xl bg-sky-50 p-4 text-lg font-semibold text-brand" data-summary-text></div>
                <dl class="mt-3 text-base" data-summary-list></dl>

                <div class="mt-4 rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">
                    SmartMMS is a reminder and logging tool. It does not calculate or recommend insulin doses and is not a medical device.
                    Follow your doctor's prescription.
                </div>

                <div class="mt-5 flex flex-wrap gap-3">
                    <x-btn data-step-back variant="ghost" class="!py-4">← Back</x-btn>
                    <x-btn type="submit" variant="success" class="!px-8 !py-4 !text-lg">✔ Save medicine</x-btn>
                </div>
            </section>
        </div>

        @if ($wizardOff)
            <div class="mt-6">
                <x-btn type="submit" variant="success" class="!px-8 !py-4 !text-lg">✔ Save medicine</x-btn>
            </div>
        @endif
    </form>

    @include('family.medicines.partials.scripts')
@endsection
