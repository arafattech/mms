{{-- Seven day checkboxes. $days = list of weekday numbers 0 (Sunday) to 6 (Saturday). --}}
@php
    $selectedDays = array_map('intval', $days ?? [0, 1, 2, 3, 4, 5, 6]);
@endphp

<fieldset data-days class="space-y-3">
    <legend class="mb-1 text-base font-semibold">On which days?</legend>

    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 hover:bg-slate-50">
        <input type="checkbox" data-days-all class="h-6 w-6 rounded border-slate-400 text-brand focus:ring-brand-light" @checked(count($selectedDays) === 7)>
        <span class="text-lg font-semibold">Every day</span>
    </label>

    <div class="grid grid-cols-7 gap-1.5 sm:gap-2">
        @foreach (\App\Models\Schedule::DAY_NAMES as $number => $name)
            <label class="cursor-pointer">
                <input type="checkbox" name="days[]" value="{{ $number }}" class="peer sr-only" @checked(in_array($number, $selectedDays, true))>
                <span class="flex h-14 items-center justify-center rounded-xl border-2 border-slate-300 bg-white text-sm font-bold text-slate-600 transition hover:border-brand-light peer-checked:border-brand peer-checked:bg-brand peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-light sm:text-base">{{ $name }}</span>
            </label>
        @endforeach
    </div>

    @error('days')<p class="text-base font-medium text-red-700">{{ $message }}</p>@enderror
</fieldset>
