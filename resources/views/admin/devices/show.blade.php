@extends('layouts.admin')

@section('title', $device->serial)
@section('header_sub', $device->name)

@section('content')
    @if ($token)
        <div class="no-print mb-5 rounded-2xl border-2 border-amber-400 bg-amber-50 p-5">
            <h2 class="text-lg font-bold text-amber-900">Device token - shown only once</h2>
            <p class="mt-1 text-base text-amber-900">
                Copy it or print the setup sheet now. Only a scrambled copy is stored, so this token can never be shown again.
                If it is lost, make a new one with "Make new token".
            </p>

            <div id="deviceToken" class="mt-3 break-all rounded-xl border border-amber-300 bg-white p-4 font-mono text-xl font-bold tracking-wide">{{ $token }}</div>

            <div class="mt-3 flex flex-wrap gap-2">
                <x-btn variant="warning" data-copy="#deviceToken">Copy token</x-btn>
                <x-btn :href="route('admin.devices.sheet', $device)" target="_blank" rel="noopener">Open printable setup sheet</x-btn>
            </div>
        </div>
    @endif

    <div class="mb-4 flex flex-wrap gap-2">
        <x-btn :href="route('admin.devices.edit', $device)" variant="secondary" size="sm">Edit details</x-btn>
        <x-btn :href="route('admin.devices.index')" variant="ghost" size="sm">All boxes</x-btn>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-bold text-brand">Live status</h2>
                <x-box-status :device="$device" />
            </div>

            <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-3 text-base">
                <div><dt class="text-sm text-slate-500">Last seen</dt><dd>{{ \App\Support\Display::dateTime($device->last_seen_at) }}</dd></div>
                <div><dt class="text-sm text-slate-500">IP address</dt><dd>{{ $device->last_ip ?: '-' }}</dd></div>
                <div><dt class="text-sm text-slate-500">Wi-Fi signal</dt><dd>{{ $device->last_rssi !== null ? $device->last_rssi.' dBm' : '-' }}</dd></div>
                <div><dt class="text-sm text-slate-500">Firmware</dt><dd>{{ $device->fw_version ?: '-' }}</dd></div>
                <div><dt class="text-sm text-slate-500">MAC</dt><dd class="break-all">{{ $device->mac ?: '-' }}</dd></div>
                <div>
                    <dt class="text-sm text-slate-500">Temperature</dt>
                    <dd>
                        {{ $device->last_temp_c !== null ? number_format($device->last_temp_c, 1).' °C' : '-' }}
                        @if ($device->temp_alarm)<x-chip tone="red">Alarm</x-chip>@endif
                    </dd>
                </div>
                <div>
                    <dt class="text-sm text-slate-500">Clock</dt>
                    <dd>{!! $device->time_valid ? '<span class="text-green-700">Correct</span>' : '<span class="text-amber-700">Not set yet</span>' !!}</dd>
                </div>
                <div><dt class="text-sm text-slate-500">Schedule version</dt><dd>{{ $device->schedule_version }}</dd></div>
                <div><dt class="text-sm text-slate-500">Compartments</dt><dd>{{ $device->slot_count }}</dd></div>
                <div><dt class="text-sm text-slate-500">Checks in every</dt><dd>{{ $device->sync_interval_sec }} seconds</dd></div>
            </dl>

            @if ($doses)
                <div class="mt-4 rounded-xl bg-slate-50 p-3 text-sm text-slate-700">
                    Last 7 days: <strong class="text-green-700">{{ $doses['confirmed'] }} taken</strong>,
                    <strong class="text-red-700">{{ $doses['missed'] }} missed</strong>,
                    {{ $doses['open'] }} waiting.
                </div>
            @endif

            <div class="mt-4 flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('admin.devices.test', $device) }}">
                    @csrf
                    <x-btn type="submit" variant="secondary" size="sm">Test box</x-btn>
                </form>
                @if ($device->pending_command === 'test')
                    <x-chip tone="blue">Test is waiting for the box</x-chip>
                @endif
            </div>
        </section>

        <section class="space-y-6">
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <h2 class="text-lg font-bold text-brand">Family</h2>
                <p class="mt-1 text-sm text-slate-500">
                    @if ($device->family)
                        Now with <a href="{{ route('admin.families.show', $device->family) }}" class="font-semibold text-brand-light hover:underline">{{ $device->family->name }}</a>
                        ({{ $device->member_id ? 'given to a member' : 'no member yet' }}).
                    @else
                        This box is in stock.
                    @endif
                    Moving a box to another family removes it from its member.
                </p>

                <form method="POST" action="{{ route('admin.devices.assign', $device) }}" class="mt-3 space-y-3">
                    @csrf
                    @method('PATCH')
                    <x-field label="Assign to family" name="family_id" as="select" :value="$device->family_id" blank="In stock (no family)"
                             :options="$families->pluck('name', 'id')->all()" />
                    <x-btn type="submit" size="sm">Save</x-btn>
                </form>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <h2 class="text-lg font-bold text-brand">Token and setup sheet</h2>
                <p class="mt-1 text-sm text-slate-500">
                    The token works like a password for the box. Make a new one if the sheet is lost or the box is given to someone else.
                    The old token stops working at once.
                </p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('admin.devices.regenerate', $device) }}"
                          onsubmit="return confirm('Make a new token? The box will stop syncing until its new token is typed into the box setup page.')">
                        @csrf
                        <x-btn type="submit" variant="warning" size="sm">Make new token</x-btn>
                    </form>
                </div>
            </div>

            <div class="rounded-2xl border border-red-200 bg-red-50 p-5">
                <h2 class="text-lg font-bold text-red-800">Delete box</h2>
                <p class="mt-1 text-sm text-red-800">Removes the box and its event history. Medicines and doses of the family are not deleted.</p>
                <form method="POST" action="{{ route('admin.devices.destroy', $device) }}" class="mt-3"
                      onsubmit="return confirm('Delete box {{ $device->serial }} for good?')">
                    @csrf
                    @method('DELETE')
                    <x-btn type="submit" variant="danger" size="sm">Delete this box</x-btn>
                </form>
            </div>
        </section>
    </div>
@endsection
