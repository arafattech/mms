{{--
    How much, with what meal, and for how long.
    $insulin: true = insulin fields only, false = tablet fields only, null = both (the wizard shows one of them).
    $schedule: the schedule being edited (for the saved values) or null.
--}}
@php
    $showOral = $insulin !== true;
    $showInsulin = $insulin !== false;
    $wizard = $insulin === null;
    $initialInsulin = old('kind', 'oral') === 'insulin';
@endphp

<div class="space-y-4">
    @if ($showOral)
        <div @if ($wizard) data-oral-only @endif class="{{ $wizard && $initialInsulin ? 'hidden' : '' }}">
            <x-field label="How much to take?" name="dose_text" :value="$schedule?->dose_text" :required="! $wizard"
                     placeholder="for example 1 tablet" hint="Keep it short, for example 1 tablet, 2 capsules or 5 ml. Short text shows fully on the box." />
        </div>
    @endif

    @if ($showInsulin)
        <div @if ($wizard) data-insulin-only @endif class="space-y-3 {{ $wizard && ! $initialInsulin ? 'hidden' : '' }}">
            <x-field label="Insulin units" name="insulin_units" type="number" :value="$schedule?->insulin_units !== null ? rtrim(rtrim(number_format($schedule->insulin_units, 1, '.', ''), '0'), '.') : null"
                     step="0.5" min="0.5" max="300" inputmode="decimal" placeholder="for example 8"
                     hint="Type the units your doctor prescribed." />
            <div class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">
                SmartMMS is a reminder and logging tool. It does not calculate or recommend insulin doses and is not a medical device.
                Follow your doctor's prescription.
            </div>
        </div>
    @endif

    <x-field label="With a meal?" name="meal_relation" as="select" :value="$schedule?->meal_relation ?? 'any'"
             :options="['any' => 'Any time', 'before_meal' => 'Before a meal', 'after_meal' => 'After a meal']" />

    <div class="grid gap-4 sm:grid-cols-2">
        <x-field label="Start date (optional)" name="start_date" type="date" :value="$schedule?->start_date?->format('Y-m-d')" hint="Leave empty to start now." />
        <x-field label="End date (optional)" name="end_date" type="date" :value="$schedule?->end_date?->format('Y-m-d')" hint="Leave empty to continue without an end." />
    </div>
</div>
