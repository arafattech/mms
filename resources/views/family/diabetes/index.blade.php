@extends('layouts.app')

@section('title', 'Diabetes care')
@section('header_sub', 'Choose a member')

@section('content')
    @include('family.diabetes.partials.disclaimer')

    @if ($members->isEmpty())
        <div class="rounded-2xl bg-white p-8 text-center shadow-sm ring-1 ring-slate-200">
            <div class="text-5xl" aria-hidden="true">🩸</div>
            <h2 class="mt-3 text-xl font-bold text-brand">No diabetic member</h2>
            <p class="mt-1 text-base text-slate-600">Open a member on the Members page and turn on "Diabetic member".</p>
            <x-btn :href="route('members.index')" class="mt-4">Go to Members</x-btn>
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($members as $person)
                @php
                    $reading = $latest[$person->id];
                    $present = $reading ? \App\Support\GlucoseLevel::present($reading->level($person)) : null;
                @endphp
                <a href="{{ route('diabetes.show', $person) }}" class="block rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 hover:ring-brand-light">
                    <div class="flex items-center gap-3">
                        <span class="h-5 w-5 rounded-full" style="background-color: {{ $person->color }}" aria-hidden="true"></span>
                        <div>
                            <h2 class="text-xl font-bold leading-tight">{{ $person->name }}</h2>
                            <div class="text-sm text-slate-500">{{ ucfirst(str_replace('type', 'type ', (string) $person->diabetes_type)) }} diabetes</div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <div class="text-sm text-slate-500">Last glucose</div>
                        @if ($reading)
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-3xl font-extrabold">{{ $reading->value_mgdl }}</span>
                                <span class="text-base text-slate-500">mg/dL</span>
                                <x-chip :tone="$present['tone']">{{ $present['label'] }}</x-chip>
                            </div>
                            <div class="text-sm text-slate-500">{{ $reading->measured_at->diffForHumans() }}</div>
                        @else
                            <div class="text-base text-slate-500">No reading yet</div>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
    @endif
@endsection
