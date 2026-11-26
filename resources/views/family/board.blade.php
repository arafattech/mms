@extends('layouts.app')

@section('title', 'Family board')
@section('header_sub', $todayText)

@section('content')
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold text-brand">Today, {{ $todayText }}</h2>
            <p class="text-base text-slate-600">{{ $family->name }}</p>
        </div>

        @if (Route::has('medicines.create') && $cards->isNotEmpty())
            <x-btn :href="route('medicines.create')" class="!px-8 !py-4 !text-lg">➕ Add medicine</x-btn>
        @endif
    </div>

    {{-- Alert strip --}}
    @if ($cards->isNotEmpty())
        @if (count($alerts) === 0)
            <div class="mb-5 rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-base font-semibold text-green-800" role="status">
                ✔ No problems right now. All boxes are connected and no dose was missed today.
            </div>
        @else
            <div class="mb-5 space-y-2" role="alert">
                @foreach ($alerts as $alert)
                    <div class="flex items-start gap-3 rounded-2xl border px-4 py-3 text-base font-semibold {{ $alert['tone'] === 'red' ? 'border-red-300 bg-red-50 text-red-900' : 'border-amber-300 bg-amber-50 text-amber-900' }}">
                        <span aria-hidden="true">{{ $alert['icon'] }}</span>
                        <span>{{ $alert['text'] }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    @endif

    @if ($cards->isEmpty())
        <div class="rounded-2xl bg-white p-8 text-center shadow-sm ring-1 ring-slate-200">
            <div class="text-5xl" aria-hidden="true">👪</div>
            <h2 class="mt-3 text-xl font-bold text-brand">No family members yet</h2>
            <p class="mt-1 text-base text-slate-600">Add the people who take medicine. Each person gets their own box.</p>
            @if (Route::has('members.create'))
                <x-btn :href="route('members.create')" class="mt-4 !px-8 !py-4 !text-lg">Add the first member</x-btn>
            @endif
        </div>
    @else
        <div class="grid gap-5 lg:grid-cols-2">
            @foreach ($cards as $card)
                @php
                    $member = $card['member'];
                    $device = $card['device'];
                    $percent = $card['total'] > 0 ? (int) round($card['taken'] / $card['total'] * 100) : 0;
                @endphp

                <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
                    <header class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 p-4">
                        <div class="flex items-center gap-3">
                            <span class="h-4 w-4 shrink-0 rounded-full ring-2 ring-white ring-offset-1" style="background-color: {{ $member->color }}" aria-hidden="true"></span>
                            <div>
                                <h3 class="text-xl font-bold leading-tight">{{ $member->name }}</h3>
                                <div class="text-sm text-slate-500">
                                    {{ $member->relation ? ucfirst($member->relation) : 'Family member' }}@if ($member->age !== null), {{ $member->age }} years @endif
                                </div>
                            </div>
                            @if ($member->isDiabetic())
                                <x-chip tone="blue">🩸 Diabetic</x-chip>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            @if ($device === null)
                                <x-chip tone="gray">No box yet</x-chip>
                            @else
                                <x-box-status :device="$device" />
                                @if ($device->temp_alarm)
                                    <x-chip tone="red">🌡️ Temperature alarm</x-chip>
                                @endif
                                @if ($device->isOnline() && ! $device->time_valid)
                                    <x-chip tone="amber">Clock not set</x-chip>
                                @endif
                            @endif
                        </div>
                    </header>

                    <div class="p-4">
                        @if ($card['total'] > 0)
                            <div class="mb-1 flex items-center justify-between text-base font-semibold">
                                <span>{{ $card['taken'] }}/{{ $card['total'] }} taken</span>
                                @if ($card['missed'] > 0)
                                    <span class="text-sm font-semibold text-red-700">{{ $card['missed'] }} missed</span>
                                @endif
                            </div>
                            <div class="h-2.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="h-full rounded-full bg-green-500" style="width: {{ $percent }}%"></div>
                            </div>

                            <ul class="mt-2 divide-y divide-slate-100">
                                @foreach ($card['doses'] as $dose)
                                    @php
                                        $schedule = $dose['schedule'];
                                        $medicine = $dose['medicine'];
                                    @endphp
                                    <li class="flex items-start gap-3 py-3">
                                        <div class="w-14 shrink-0 text-lg font-bold tabular-nums">{{ $dose['time'] }}</div>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-base font-semibold">{{ $medicine->label() }}</div>
                                            <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-600">
                                                <x-slot-chip :number="$medicine->slot" />
                                                <span>{{ $schedule->dose_text }}</span>
                                                @if ($medicine->isInsulin())
                                                    <x-chip tone="amber">Insulin</x-chip>
                                                @endif
                                                @if ($schedule->meal_relation === 'before_meal')
                                                    <x-chip tone="gray">before meal</x-chip>
                                                @elseif ($schedule->meal_relation === 'after_meal')
                                                    <x-chip tone="gray">after meal</x-chip>
                                                @endif
                                            </div>
                                        </div>
                                        <x-chip :tone="$dose['tone']">{{ $dose['label'] }}</x-chip>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="py-3 text-base text-slate-500">No medicine to take today.</p>
                        @endif
                    </div>

                    @if ($device === null)
                        <footer class="border-t border-slate-100 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                            This member has no box yet.
                            @if (Route::has('members.edit'))
                                <a href="{{ route('members.edit', $member) }}" class="font-semibold text-brand-light hover:underline">Give a box</a>
                            @endif
                        </footer>
                    @endif
                </section>
            @endforeach
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        // Keep the board fresh: reload once a minute while the page is in view.
        setTimeout(function reload() {
            if (document.hidden) { setTimeout(reload, 15000); return; }
            location.reload();
        }, 60000);
    </script>
@endpush
