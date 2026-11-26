@extends('layouts.public')

@section('title', 'Never miss a dose')
@section('description', 'SmartMMS: one dashboard for your whole family. Smart medicine boxes beep and light up the right compartment at the right time.')

@section('content')
    {{-- Hero --}}
    <section class="bg-gradient-to-b from-sky-50 to-white">
        <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 py-12 md:grid-cols-2 md:py-20">
            <div>
                <h1 class="text-4xl font-extrabold leading-tight tracking-tight text-brand md:text-5xl">
                    Never miss a dose.<br>One dashboard for your whole family.
                </h1>
                <p class="mt-4 text-xl text-slate-600">
                    Every family member gets a smart medicine box. At dose time it beeps and lights up the exact compartment.
                    You see on your phone who has taken their medicine and who has not.
                </p>
                <div class="mt-7 flex flex-col gap-3 sm:flex-row">
                    <x-btn :href="route('site.request')" class="!px-8 !py-4 !text-lg">Request an account</x-btn>
                    <x-btn :href="route('site.how')" variant="secondary" class="!px-8 !py-4 !text-lg">See how it works</x-btn>
                </div>
                <p class="mt-4 text-base text-slate-500">Already a customer? <a href="{{ route('login') }}" class="font-semibold text-brand-light hover:underline">Log in</a></p>
            </div>

            {{-- A simple picture of the family board --}}
            <div class="rounded-3xl bg-white p-5 shadow-xl ring-1 ring-slate-200" aria-hidden="true">
                <div class="text-sm font-semibold uppercase tracking-wide text-slate-400">Family board - today</div>

                <div class="mt-3 space-y-3">
                    <div class="rounded-2xl border border-slate-200 p-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2 text-lg font-bold"><span class="h-3 w-3 rounded-full bg-pink-500"></span>Mother</div>
                            <x-chip tone="green">● Box online</x-chip>
                        </div>
                        <div class="mt-2 flex items-center justify-between text-base">
                            <span><x-chip tone="brand">Slot 1</x-chip> Blood pressure tablet · 08:00</span>
                            <x-chip tone="green">✔ Taken</x-chip>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 p-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2 text-lg font-bold"><span class="h-3 w-3 rounded-full bg-sky-600"></span>Father <x-chip tone="blue">Diabetic</x-chip></div>
                            <x-chip tone="green">● Box online</x-chip>
                        </div>
                        <div class="mt-2 space-y-2 text-base">
                            <div class="flex items-center justify-between"><span><x-chip tone="brand">Slot 2</x-chip> Insulin 8 units · 07:45</span><x-chip tone="green">✔ Taken</x-chip></div>
                            <div class="flex items-center justify-between"><span><x-chip tone="brand">Slot 1</x-chip> Metformin · 20:00</span><x-chip tone="amber">Waiting</x-chip></div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-amber-300 bg-amber-50 p-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2 text-lg font-bold"><span class="h-3 w-3 rounded-full bg-emerald-500"></span>Child</div>
                            <x-chip tone="amber">Offline - last seen 2 h ago</x-chip>
                        </div>
                        <div class="mt-2 flex items-center justify-between text-base">
                            <span><x-chip tone="brand">Slot 1</x-chip> Vitamin D · 09:00</span>
                            <x-chip tone="red">Missed</x-chip>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Three steps --}}
    <section class="mx-auto max-w-6xl px-4 pt-14">
        <h2 class="text-center text-3xl font-extrabold text-brand">Simple for everyone in the family</h2>
        <div class="mt-8 grid gap-5 md:grid-cols-3">
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-brand text-xl font-bold text-white">1</div>
                <h3 class="mt-4 text-xl font-bold">We set it up for you</h3>
                <p class="mt-1 text-base text-slate-600">You send a request. Our team calls you, opens your family account and sends the boxes with a simple setup sheet.</p>
            </div>
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-brand text-xl font-bold text-white">2</div>
                <h3 class="mt-4 text-xl font-bold">Add medicines in one place</h3>
                <p class="mt-1 text-base text-slate-600">From one dashboard you choose the person, the medicine, the compartment and the times. No need to touch the box.</p>
            </div>
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-brand text-xl font-bold text-white">3</div>
                <h3 class="mt-4 text-xl font-bold">The box reminds, you can relax</h3>
                <p class="mt-1 text-base text-slate-600">The box beeps and lights the right compartment. One press on Confirm and your dashboard shows the dose as taken.</p>
            </div>
        </div>
    </section>

    {{-- Features --}}
    <section class="mx-auto max-w-6xl px-4 pt-14">
        <h2 class="text-center text-3xl font-extrabold text-brand">Made for real families</h2>
        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                ['👪', 'One account, every person', 'A mother, a father, a child: each has their own box and their own colour on the family board.'],
                ['💡', 'The right compartment lights up', 'If two medicines are due together, both compartments light up. One press on Confirm confirms them all.'],
                ['🚨', 'Alerts that matter', 'See at once if a box is offline, a dose was missed or the storage temperature is out of range.'],
                ['🩸', 'Diabetes care built in', 'Insulin and tablets in separate lists, a glucose log with a chart, and an insulin storage temperature check.'],
                ['🕘', 'Full history', 'Who took what and when. Filter by person and date, and download it as a spreadsheet for the doctor.'],
                ['🤝', 'Real people help you', 'We set it up, answer the phone and replace or reset a box when something goes wrong.'],
            ] as [$icon, $title, $text])
                <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                    <div class="text-3xl" aria-hidden="true">{{ $icon }}</div>
                    <h3 class="mt-3 text-xl font-bold">{{ $title }}</h3>
                    <p class="mt-1 text-base text-slate-600">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Human support strip --}}
    <section class="mx-auto mt-14 max-w-6xl px-4">
        <div class="flex flex-col items-start gap-4 rounded-3xl bg-sky-50 p-8 ring-1 ring-sky-200 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-2xl font-extrabold text-brand">You are never alone with it</h2>
                <p class="mt-1 text-lg text-slate-700">Call us on <strong>{{ config('smartmms.support_phone') }}</strong>. {{ config('smartmms.support_hours') }}.</p>
            </div>
            <x-btn :href="route('site.support')" variant="secondary">How we support you</x-btn>
        </div>
    </section>

    @include('site.partials.cta')
@endsection
