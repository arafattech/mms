{{-- Several times at once: quick buttons, a time box, and a chip for every chosen time. $times = list of "HH:MM". --}}
@php
    $chosen = collect($times ?? [])->filter()->unique()->sort()->values();
    $presets = ['08:00' => 'Morning 08:00', '13:00' => 'Noon 13:00', '20:00' => 'Evening 20:00', '22:00' => 'Night 22:00'];
@endphp

<div data-time-chips class="space-y-3">
    <div class="flex flex-wrap gap-2">
        @foreach ($presets as $value => $label)
            <button type="button" data-time-preset="{{ $value }}" class="rounded-full bg-slate-100 px-4 py-2 text-base font-semibold text-slate-700 hover:bg-slate-200">+ {{ $label }}</button>
        @endforeach
    </div>

    <div class="flex items-end gap-2">
        <div class="flex-1">
            <label for="timeInput" class="mb-1 block text-base font-semibold">Or pick any time</label>
            <input id="timeInput" type="time" data-time-input value="08:00"
                   class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-lg focus:border-brand-light focus:outline-none focus:ring-2 focus:ring-brand-light/30">
        </div>
        <button type="button" data-time-add class="rounded-xl bg-brand px-5 py-3 text-base font-semibold text-white hover:bg-brand-light">Add time</button>
    </div>

    <div>
        <div class="mb-1 text-base font-semibold">Chosen times</div>
        <div data-time-list class="flex min-h-[3rem] flex-wrap items-center gap-2 rounded-xl border border-dashed border-slate-300 p-3">
            @foreach ($chosen as $time)
                <span data-chip="{{ $time }}" class="inline-flex items-center gap-2 rounded-full bg-brand px-4 py-2 text-lg font-bold text-white">
                    <span>{{ $time }}</span>
                    <button type="button" data-time-remove aria-label="Remove {{ $time }}" class="text-xl leading-none text-white/80 hover:text-white">&times;</button>
                    <input type="hidden" name="times[]" value="{{ $time }}">
                </span>
            @endforeach
            <span data-time-empty class="text-base text-slate-400 {{ $chosen->isEmpty() ? '' : 'hidden' }}">No time chosen yet</span>
        </div>
        <p class="mt-1 text-sm text-slate-500">Choose every time of the day this medicine is taken. You can add as many as you need.</p>
    </div>

    @error('times')<p class="text-base font-medium text-red-700">{{ $message }}</p>@enderror
    @error('times.*')<p class="text-base font-medium text-red-700">{{ $message }}</p>@enderror
</div>
