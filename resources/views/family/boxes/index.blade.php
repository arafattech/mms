@extends('layouts.app')

@section('title', 'Boxes')
@section('header_sub', 'Your medicine boxes')

@section('content')
    @php
        $anyNeverConnected = $boxes->contains(fn ($box) => $box->last_seen_at === null);
        $signal = function (?int $rssi): string {
            if ($rssi === null) {
                return '-';
            }

            return match (true) {
                $rssi >= -60 => "Strong ({$rssi} dBm)",
                $rssi >= -75 => "Good ({$rssi} dBm)",
                $rssi >= -85 => "Weak ({$rssi} dBm)",
                default => "Very weak ({$rssi} dBm)",
            };
        };
    @endphp

    <div class="space-y-4">
        @forelse ($boxes as $box)
            @php
                $temperature = $box->last_temp_c;
                ['tone' => $tone, 'text' => $tempText] = $box->temperatureState();
            @endphp

            <article class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-bold leading-tight">{{ $box->serial }}</h2>
                        <div class="text-base text-slate-600">
                            @if ($box->member)
                                <span class="mr-1 inline-block h-3 w-3 rounded-full align-middle" style="background-color: {{ $box->member->color }}"></span>{{ $box->member->name }}'s box
                            @else
                                Not given to anyone yet
                            @endif
                            · {{ $box->slot_count }} compartments
                        </div>
                    </div>
                    <x-box-status :device="$box" />
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 text-base md:grid-cols-4">
                    <div><dt class="text-sm text-slate-500">Last seen</dt><dd>{{ $box->last_seen_at ? $box->lastSeenText() : 'never' }}</dd></div>
                    <div><dt class="text-sm text-slate-500">Wi-Fi signal</dt><dd>{{ $signal($box->last_rssi) }}</dd></div>
                    <div><dt class="text-sm text-slate-500">Firmware</dt><dd>{{ $box->fw_version ?: '-' }}</dd></div>
                    <div>
                        <dt class="text-sm text-slate-500">Clock</dt>
                        <dd>{!! $box->time_valid ? '<span class="font-semibold text-green-700">Correct</span>' : '<span class="font-semibold text-amber-700">Not set yet</span>' !!}</dd>
                    </div>
                    <div class="col-span-2">
                        <dt class="text-sm text-slate-500">Storage temperature</dt>
                        <dd class="flex flex-wrap items-center gap-2">
                            <span class="text-lg font-bold">{{ $temperature !== null ? number_format($temperature, 1).' °C' : '-' }}</span>
                            <x-chip :tone="$tone">{{ $tempText }}</x-chip>
                            @if ($box->temp_monitor)
                                <span class="text-sm text-slate-500">safe: {{ number_format($box->temp_min, 1) }} to {{ number_format($box->temp_max, 1) }} °C</span>
                            @endif
                        </dd>
                    </div>
                    <div class="col-span-2">
                        <dt class="text-sm text-slate-500">Settings</dt>
                        <dd class="text-sm text-slate-700">
                            {{ \App\Support\TimezoneOptions::label($box->tz_offset_min) }} · snooze {{ $box->snooze_minutes }} min ·
                            missed after {{ $box->missed_after_minutes }} min · buzzer {{ $box->buzzer_enabled ? 'on' : 'off' }}
                        </dd>
                    </div>
                </dl>

                <div class="mt-4 flex flex-wrap gap-2">
                    <x-btn :href="route('boxes.edit', $box)" variant="secondary" size="sm">⚙ Settings</x-btn>

                    <form method="POST" action="{{ route('boxes.test', $box) }}">
                        @csrf
                        <x-btn type="submit" variant="secondary" size="sm">🔔 Test box</x-btn>
                    </form>

                    @if ($box->member)
                        @can('unassign', $box)
                            <form method="POST" action="{{ route('boxes.unassign', $box) }}"
                                  onsubmit="return confirm('Take {{ e($box->serial) }} away from {{ e($box->member->name) }}? It stops reminding until you give it to someone.')">
                                @csrf
                                @method('PATCH')
                                <x-btn type="submit" variant="warning" size="sm">Take away from {{ $box->member->name }}</x-btn>
                            </form>
                        @endcan
                    @endif
                </div>

                @if ($box->pending_command === 'test')
                    <x-chip tone="blue" class="mt-3">Test is waiting for the box</x-chip>
                @endif

                @if (! $box->member)
                    <form method="POST" action="{{ route('boxes.assign', $box) }}" class="mt-4 flex flex-wrap items-end gap-2 rounded-xl bg-slate-50 p-3">
                        @csrf
                        @method('PATCH')
                        @if ($freeMembers->isEmpty())
                            <p class="text-sm text-slate-600">Every member already has a box. Add a new member to use this box.</p>
                        @else
                            <div class="min-w-[12rem] flex-1">
                                <label for="member_{{ $box->id }}" class="mb-1 block text-sm font-semibold">Give this box to</label>
                                <select id="member_{{ $box->id }}" name="member_id" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-base">
                                    @foreach ($freeMembers as $person)
                                        <option value="{{ $person->id }}">{{ $person->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <x-btn type="submit" size="sm">Give box</x-btn>
                        @endif
                    </form>
                @endif
            </article>
        @empty
            <div class="rounded-2xl bg-white p-8 text-center shadow-sm ring-1 ring-slate-200">
                <div class="text-5xl" aria-hidden="true">📦</div>
                <h2 class="mt-3 text-xl font-bold text-brand">No boxes yet</h2>
                <p class="mt-1 text-base text-slate-600">
                    The SmartMMS team prepares your boxes. Call {{ config('smartmms.support_phone') }} to get one.
                </p>
            </div>
        @endforelse
    </div>

    {{-- Guides --}}
    <div class="mt-8 space-y-3">
        <details class="group rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200" @if ($anyNeverConnected) open @endif>
            <summary class="flex cursor-pointer list-none items-center justify-between text-lg font-bold text-brand">
                <span>📶 Start your box at home</span>
                <span class="text-2xl leading-none transition group-open:rotate-45" aria-hidden="true">+</span>
            </summary>
            <ol class="mt-4 space-y-3 text-base">
                @foreach ([
                    ['Power on', 'Plug the box in at home with its USB cable. We already put your home Wi-Fi in it.'],
                    ['Wait a minute or two', 'The box connects by itself and shows Online above.'],
                    ['Not online?', 'Check that your home Wi-Fi works and the box has power. If your Wi-Fi name or password changed, call us and we update it for you.'],
                ] as $i => [$title, $text])
                    <li class="flex gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand font-bold text-white">{{ $i + 1 }}</span>
                        <span><strong>{{ $title }}.</strong> {{ $text }}</span>
                    </li>
                @endforeach
            </ol>

            <p class="mt-3 text-sm text-slate-500">
                Need help? Call {{ config('smartmms.support_phone') }}.
            </p>
        </details>

        <details class="group rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <summary class="flex cursor-pointer list-none items-center justify-between text-lg font-bold text-brand">
                <span>🔘 The two buttons</span>
                <span class="text-2xl leading-none transition group-open:rotate-45" aria-hidden="true">+</span>
            </summary>
            <dl class="mt-4 space-y-3 text-base">
                <div><dt class="font-bold">Confirm</dt><dd class="text-slate-700">"I took my medicine." Confirms every compartment that is lit.</dd></div>
                <div><dt class="font-bold">Snooze</dt><dd class="text-slate-700">"Remind me again in a few minutes."</dd></div>
                <div><dt class="font-bold">Hold both buttons for 15 seconds</dt><dd class="text-slate-700">Factory reset. The box forgets its Wi-Fi and settings and has to be set up by us again. Ask us first.</dd></div>
            </dl>
        </details>

        <details class="group rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <summary class="flex cursor-pointer list-none items-center justify-between text-lg font-bold text-brand">
                <span>💡 What the lights mean</span>
                <span class="text-2xl leading-none transition group-open:rotate-45" aria-hidden="true">+</span>
            </summary>
            <ul class="mt-4 space-y-3 text-base">
                <li class="flex items-center gap-3"><span class="h-4 w-4 shrink-0 rounded-full bg-slate-800"></span><span>A compartment light is on: <strong>take the medicine in that compartment</strong>.</span></li>
                <li class="flex items-center gap-3"><span class="h-4 w-4 shrink-0 rounded-full bg-yellow-400"></span><span>Yellow, steady: a normal reminder.</span></li>
                <li class="flex items-center gap-3"><span class="h-4 w-4 shrink-0 animate-pulse rounded-full bg-yellow-400"></span><span>Yellow, blinking fast: insulin.</span></li>
                <li class="flex items-center gap-3"><span class="h-4 w-4 shrink-0 rounded-full bg-yellow-400"></span><span>Yellow, blinking slowly: you pressed Snooze. The box will remind you again.</span></li>
                <li class="flex items-center gap-3"><span class="h-4 w-4 shrink-0 rounded-full bg-green-500"></span><span>Green: confirmed.</span></li>
                <li class="flex items-center gap-3"><span class="h-4 w-4 shrink-0 rounded-full bg-red-500"></span><span>Red: the dose was missed.</span></li>
                <li class="flex items-center gap-3"><span class="h-4 w-4 shrink-0 animate-pulse rounded-full bg-red-500"></span><span>Red, double blink: the storage temperature is out of range.</span></li>
            </ul>
        </details>
    </div>
@endsection
