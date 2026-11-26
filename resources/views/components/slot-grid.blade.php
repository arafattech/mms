{{--
    Picture of a member's box: one big button per compartment, named by the time of day it is for
    (Morning, Noon, Night). A compartment can hold many medicines; the ones already in it are listed.
    The prop is "selected" (never "slot": reserved by Blade).
--}}
@props(['member', 'device' => null, 'contents' => [], 'selected' => null, 'none' => false, 'active' => true])

@php
    $count = (int) ($device?->slot_count ?? 0);
    $labels = $device?->slotLabels() ?? [];
@endphp

<div data-grid-for="{{ $member->id }}" class="{{ $active ? '' : 'hidden' }}">
    @if ($count === 0)
        <input type="hidden" name="slot" value="" @disabled(! $active)>
        <div class="rounded-xl bg-amber-50 p-4 text-base text-amber-900">
            {{ $member->name }} has no box yet, so there is no compartment to choose.
            You can still save the medicine. Give {{ $member->name }} a box on the Members page to get reminders.
        </div>
    @else
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            @for ($number = 1; $number <= $count; $number++)
                @php
                    $inside = $contents[$number] ?? [];
                @endphp
                <label class="cursor-pointer">
                    <input type="radio" name="slot" value="{{ $number }}" class="peer sr-only"
                           @disabled(! $active)
                           @checked($selected !== null && (int) $selected === $number)>
                    <span class="block rounded-2xl border-2 border-slate-300 bg-white p-4 text-center transition hover:border-brand-light peer-checked:border-brand peer-checked:bg-sky-50 peer-checked:ring-2 peer-checked:ring-brand/40 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-light">
                        <span class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Compartment {{ $number }}</span>
                        <span class="block truncate text-2xl font-extrabold text-brand">{{ $labels[$number] ?? $number }}</span>
                        <span class="mt-1 block text-sm font-medium text-slate-600" @if ($inside !== []) title="{{ implode(', ', $inside) }}" @endif>
                            @if ($inside === [])
                                Empty
                            @else
                                {{ count($inside) }} {{ \Illuminate\Support\Str::plural('medicine', count($inside)) }}: <span class="truncate">{{ \Illuminate\Support\Str::limit(implode(', ', $inside), 28) }}</span>
                            @endif
                        </span>
                    </span>
                </label>
            @endfor

            <label class="cursor-pointer">
                <input type="radio" name="slot" value="" class="peer sr-only" @disabled(! $active) @checked($none)>
                <span class="flex h-full min-h-[7.5rem] flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-white p-4 text-center transition hover:border-brand-light peer-checked:border-brand peer-checked:bg-sky-50 peer-checked:ring-2 peer-checked:ring-brand/40">
                    <span class="text-base font-bold text-slate-700">No compartment</span>
                    <span class="text-sm text-slate-500">The box will beep but no light shows</span>
                </span>
            </label>
        </div>
    @endif
</div>
