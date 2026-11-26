@extends('layouts.public')

@section('title', 'Human support')
@section('description', 'Real people set up your SmartMMS account and boxes and help you by phone, WhatsApp and email.')

@section('content')
    @php
        $whatsappDigits = preg_replace('/\D+/', '', (string) config('smartmms.support_whatsapp'));
        $phoneLink = preg_replace('/[^0-9+]/', '', (string) config('smartmms.support_phone'));
    @endphp

    <section class="bg-gradient-to-b from-sky-50 to-white">
        <div class="mx-auto max-w-4xl px-4 py-12 text-center">
            <h1 class="text-4xl font-extrabold tracking-tight text-brand">Real people, real help</h1>
            <p class="mt-3 text-xl text-slate-600">You do not have to work out technology on your own. We set it up and we stay with you.</p>
        </div>
    </section>

    <section class="mx-auto max-w-5xl px-4">
        <div class="grid gap-4 md:grid-cols-3">
            <a href="tel:{{ $phoneLink }}" class="rounded-2xl bg-white p-6 text-center shadow-sm ring-1 ring-slate-200 hover:ring-brand-light">
                <div class="text-4xl" aria-hidden="true">📞</div>
                <div class="mt-2 text-lg font-bold text-brand">Call us</div>
                <div class="text-lg">{{ config('smartmms.support_phone') }}</div>
            </a>
            <a href="https://wa.me/{{ $whatsappDigits }}" rel="noopener" class="rounded-2xl bg-white p-6 text-center shadow-sm ring-1 ring-slate-200 hover:ring-brand-light">
                <div class="text-4xl" aria-hidden="true">💬</div>
                <div class="mt-2 text-lg font-bold text-brand">WhatsApp</div>
                <div class="text-lg">{{ config('smartmms.support_whatsapp') }}</div>
            </a>
            <a href="mailto:{{ config('smartmms.support_email') }}" class="rounded-2xl bg-white p-6 text-center shadow-sm ring-1 ring-slate-200 hover:ring-brand-light">
                <div class="text-4xl" aria-hidden="true">✉️</div>
                <div class="mt-2 text-lg font-bold text-brand">Email</div>
                <div class="break-all text-lg">{{ config('smartmms.support_email') }}</div>
            </a>
        </div>
        <p class="mt-4 text-center text-lg text-slate-600">🕘 {{ config('smartmms.support_hours') }}</p>
    </section>

    <section class="mx-auto mt-12 max-w-4xl px-4">
        <h2 class="text-2xl font-extrabold text-brand">How we help you</h2>
        <ul class="mt-4 space-y-4">
            @foreach ([
                ['We open your account', 'You never create an account yourself. After your request, our team calls you, checks the details and opens your family account.'],
                ['We prepare your boxes', 'We choose the number of compartments, register each box to your family and print a setup sheet with the website address and the device token.'],
                ['A setup call if you want one', 'We can stay on the phone while your first box comes online at home.'],
                ['Lost password? We reset it', 'If someone forgets the password, call us. We make a temporary password and you choose a new one at the next login.'],
                ['A box that does not connect', 'We check whether it is online, help with the Wi-Fi, reset it or replace it. A new box gets a new token, and the old one stops working.'],
                ['Changes in your family', 'A new baby, a grandparent moving in: we add boxes and logins. You can add relatives\' logins yourself from the dashboard.'],
            ] as [$title, $text])
                <li class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <h3 class="text-xl font-bold">{{ $title }}</h3>
                    <p class="mt-1 text-lg text-slate-700">{{ $text }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="mx-auto mt-12 grid max-w-4xl gap-6 px-4 md:grid-cols-2">
        <div class="rounded-2xl bg-sky-50 p-6 ring-1 ring-sky-200">
            <h2 class="text-xl font-bold text-brand">Please have ready when you call</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-lg text-slate-700">
                <li>Your family name</li>
                <li>The serial number of the box (for example SMMS-0001), printed on the setup sheet</li>
                <li>What the box lights are doing, if you can see them</li>
            </ul>
        </div>

        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-xl font-bold text-brand">How fast do we answer?</h2>
            <p class="mt-2 text-lg text-slate-700">
                We answer calls during our opening hours. Requests and emails get an answer within one working day.
                A medicine reminder that stops working is always our first priority.
            </p>
        </div>
    </section>

    <section class="mx-auto mt-12 max-w-4xl px-4">
        <div class="rounded-2xl border-2 border-green-300 bg-green-50 p-6">
            <h2 class="text-xl font-bold text-green-900">🔒 Your privacy</h2>
            <p class="mt-1 text-lg text-green-900">
                Our staff can see whether your box is online and how many doses were taken or missed. They cannot see which medicines you take,
                your glucose readings or your family's names on the boxes.
            </p>
        </div>
    </section>

    @include('site.partials.cta')
@endsection
