@extends('layouts.app')

@section('title', 'Box settings')
@section('header_sub', $device->serial)

@section('content')
    <form method="POST" action="{{ route('boxes.update', $device) }}" class="mx-auto max-w-2xl space-y-6" novalidate>
        @csrf
        @method('PUT')

        <section class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">Time</h2>
            <x-field label="Timezone of the box" name="tz_offset_min" as="select" :value="$device->tz_offset_min" :options="$timezones" required
                     hint="Dose times are always the clock time at the box. Bangladesh is UTC+06:00." />
        </section>

        <section class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">Compartments</h2>
            <p class="text-base text-slate-600">
                Name each compartment by the time of day its medicines are taken. You put all the morning medicines in the compartment named Morning, and so on.
                One compartment can hold many medicines.
            </p>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($device->slotLabels() as $number => $label)
                    <x-field :label="'Compartment '.$number" :name="'slot_labels['.$number.']'" :value="old('slot_labels.'.$number, $label)" maxlength="20" autocomplete="off" />
                @endforeach
            </div>
        </section>

        <section class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">Reminders</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-field label="Snooze (minutes)" name="snooze_minutes" type="number" :value="$device->snooze_minutes" min="1" max="30" inputmode="numeric" required
                         hint="How long the Snooze button waits." />
                <x-field label="Missed after (minutes)" name="missed_after_minutes" type="number" :value="$device->missed_after_minutes" min="5" max="240" inputmode="numeric" required
                         hint="A dose nobody confirmed counts as missed after this." />
            </div>

            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-4 hover:bg-slate-50">
                <input type="checkbox" name="buzzer_enabled" value="1" class="h-6 w-6 rounded border-slate-400 text-brand focus:ring-brand-light" @checked(old('_token') ? old('buzzer_enabled') : $device->buzzer_enabled)>
                <span>
                    <span class="block text-lg font-semibold">Buzzer on</span>
                    <span class="block text-sm text-slate-500">Turn it off for quiet nights. The lights still work.</span>
                </span>
            </label>
        </section>

        <section class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">Storage temperature</h2>

            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-4 hover:bg-slate-50">
                <input type="checkbox" name="temp_monitor" value="1" class="h-6 w-6 rounded border-slate-400 text-brand focus:ring-brand-light" @checked(old('_token') ? old('temp_monitor') : $device->temp_monitor)>
                <span>
                    <span class="block text-lg font-semibold">Watch the temperature</span>
                    <span class="block text-sm text-slate-500">The box shows a red double blink and you get an alert when it is out of range.</span>
                </span>
            </label>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-field label="Lowest safe (°C)" name="temp_min" type="number" :value="number_format($device->temp_min, 1, '.', '')" step="0.5" min="-10" max="30" inputmode="decimal" required />
                <x-field label="Highest safe (°C)" name="temp_max" type="number" :value="number_format($device->temp_max, 1, '.', '')" step="0.5" min="0" max="45" inputmode="decimal" required />
            </div>
            <p class="text-sm text-slate-500">
                Check the label of your medicine. Unopened insulin is usually kept in a fridge (2 to 8 °C); insulin in use is usually kept at room temperature.
            </p>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">Connection</h2>
            <x-field label="The box checks in every (seconds)" name="sync_interval_sec" type="number" :value="$device->sync_interval_sec" min="15" max="600" inputmode="numeric" required
                     hint="A shorter time means changes and the Test button reach the box faster. 60 is a good choice. A box that has not checked in for 3 times this long shows as offline." />
        </section>

        <div class="flex flex-wrap gap-3">
            <x-btn type="submit" class="!px-8 !py-4 !text-lg">Save settings</x-btn>
            <x-btn :href="route('boxes.index')" variant="ghost" class="!py-4">Cancel</x-btn>
        </div>
    </form>
@endsection
