@extends('layouts.public')

@section('title', 'Request received')

@section('content')
    <section class="mx-auto max-w-2xl px-4 py-16 text-center">
        <div class="rounded-3xl bg-white p-8 shadow-lg ring-1 ring-slate-200">
            <div class="text-6xl" aria-hidden="true">✅</div>
            <h1 class="mt-3 text-3xl font-extrabold text-brand">Thank you! We received your request.</h1>
            <p class="mt-3 text-xl text-slate-700">
                Our team will contact you within <strong>1 working day</strong> to set up your family account.
                You can log in after the company has approved it.
            </p>

            <div class="mt-6 rounded-2xl bg-sky-50 p-4 text-lg text-slate-700">
                In a hurry? Call us on <strong>{{ config('smartmms.support_phone') }}</strong><br>
                <span class="text-base text-slate-500">{{ config('smartmms.support_hours') }}</span>
            </div>

            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-center">
                <x-btn :href="route('site.how')">See how it works</x-btn>
                <x-btn :href="route('home')" variant="secondary">Back to the start page</x-btn>
            </div>
        </div>
    </section>
@endsection
