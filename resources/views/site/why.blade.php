@extends('layouts.public')

@section('title', 'Why a family needs SmartMMS')
@section('description', 'Forgotten doses, double doses, elderly parents, children and insulin timing: why families choose SmartMMS.')

@section('content')
    <section class="bg-gradient-to-b from-sky-50 to-white">
        <div class="mx-auto max-w-4xl px-4 py-12 text-center">
            <h1 class="text-4xl font-extrabold tracking-tight text-brand">Why a family needs SmartMMS</h1>
            <p class="mt-3 text-xl text-slate-600">Medicines are easy to forget and hard to keep track of when several people take several medicines.</p>
        </div>
    </section>

    <section class="mx-auto max-w-5xl px-4">
        <div class="grid gap-5 md:grid-cols-2">
            @foreach ([
                ['😟', 'Forgotten and double doses', 'A busy day, a changed routine, a phone call: one forgotten tablet, or a second one "just in case". The box reminds at the right time, and the compartment light shows what to take.'],
                ['👵', 'Parents who live alone or far away', 'You can see from your own phone whether your mother took her morning tablet, without calling her every day. If a dose is missed you know, and can call.'],
                ['🧒', 'Children and teenagers', 'Children should not manage medicine alone, and parents cannot be everywhere. The child presses Confirm, the parent sees it.'],
                ['💊', 'Many medicines, many people', 'Three people with two or three medicines each is a lot to remember. One dashboard keeps every person, medicine, compartment and time in one place.'],
                ['🩸', 'Diabetes and insulin timing', 'Insulin before a meal, a tablet after it, a long-acting dose at night. SmartMMS keeps insulin and tablets apart, logs glucose readings with a simple chart, and checks the insulin storage temperature.'],
                ['🌡️', 'Medicine stored the right way', 'Some medicines, such as insulin, must be kept in the right temperature range. The box measures it and warns you with a red light and an alert on your dashboard.'],
                ['📋', 'A clear record for the doctor', 'See the full history of what was taken and missed, filter it by person and date, and download it as a spreadsheet to show your doctor.'],
                ['🔒', 'Private by design', 'Only your family sees your medicines. Our company staff can see whether a box is online and how many doses were taken, never which medicines.'],
            ] as [$icon, $title, $text])
                <article class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                    <div class="text-3xl" aria-hidden="true">{{ $icon }}</div>
                    <h2 class="mt-2 text-xl font-bold text-brand">{{ $title }}</h2>
                    <p class="mt-1 text-lg text-slate-700">{{ $text }}</p>
                </article>
            @endforeach
        </div>

        <div class="mt-8 rounded-2xl border-2 border-amber-300 bg-amber-50 p-6">
            <p class="text-lg text-amber-900">
                <strong>Please note:</strong> SmartMMS is a reminder and logging tool. It is not a medical device and does not replace medical advice.
                Always follow your doctor's prescription.
            </p>
        </div>
    </section>

    @include('site.partials.cta')
@endsection
