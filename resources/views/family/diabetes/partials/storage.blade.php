{{-- Insulin storage panel: the box measures the temperature inside. $device may be null. --}}
<section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
    <h2 class="text-lg font-bold text-brand">🌡️ Insulin storage</h2>

    @if ($device === null)
        <p class="mt-2 text-base text-slate-600">This member has no box yet. The box measures the storage temperature. Give a box on the Members page.</p>
    @else
        @php
            ['tone' => $tone, 'text' => $stateText] = $device->temperatureState();
        @endphp

        <div class="mt-3 flex flex-wrap items-center gap-3">
            <span class="text-3xl font-extrabold">{{ $device->last_temp_c !== null ? number_format($device->last_temp_c, 1).' °C' : '-' }}</span>
            <x-chip :tone="$tone">{{ $stateText }}</x-chip>
            <x-box-status :device="$device" />
        </div>

        <dl class="mt-3 grid grid-cols-2 gap-3 text-base">
            <div>
                <dt class="text-sm text-slate-500">Safe range</dt>
                <dd class="font-semibold">{{ number_format($device->temp_min, 1) }} to {{ number_format($device->temp_max, 1) }} °C</dd>
            </div>
            <div>
                <dt class="text-sm text-slate-500">Last reading</dt>
                <dd class="font-semibold">{{ $device->last_seen_at ? $device->lastSeenText() : 'never' }}</dd>
            </div>
        </dl>

        @unless ($device->temp_monitor)
            <p class="mt-3 text-sm font-medium text-amber-800">The temperature watch is switched off for this box.</p>
        @endunless
    @endif

    <p class="mt-3 text-sm text-slate-600">
        Check your insulin label. Unopened insulin is usually kept in a fridge (2-8 C); in-use insulin is usually at room temperature. Adjust the limits in box settings.
        @if ($device !== null)
            <a href="{{ route('boxes.edit', $device) }}" class="font-semibold text-brand-light hover:underline">Open box settings</a>
        @endif
    </p>
</section>
