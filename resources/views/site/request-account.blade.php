@extends('layouts.public')

@section('title', 'Request an account')
@section('description', 'Ask for a SmartMMS family account. Our team will call you and set everything up.')

@section('content')
    <section class="bg-gradient-to-b from-sky-50 to-white">
        <div class="mx-auto max-w-3xl px-4 py-10 text-center">
            <h1 class="text-4xl font-extrabold tracking-tight text-brand">Request an account</h1>
            <p class="mt-3 text-xl text-slate-600">Tell us a little about your family. We will call you, set everything up and send you the boxes. No password and no payment now.</p>
        </div>
    </section>

    <section class="mx-auto max-w-2xl px-4">
        <form method="POST" action="{{ route('site.request.store') }}" class="space-y-5 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200" novalidate>
            @csrf

            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-base font-medium text-red-800" role="alert">
                    Please check the red messages below.
                </div>
            @endif

            {{-- Honeypot: people never see this field, spam bots fill it in. --}}
            <div class="hidden" aria-hidden="true">
                <label for="company_url">Leave this empty</label>
                <input id="company_url" name="company_url" type="text" tabindex="-1" autocomplete="off" value="">
            </div>

            <x-field label="Family name" name="family_name" required placeholder="for example Rahman Family" autocomplete="family-name" />
            <x-field label="Your name" name="contact_name" required autocomplete="name" />
            <x-field label="Your email" name="email" type="email" required autocomplete="email" />
            <x-field label="Your phone number" name="phone" type="tel" required autocomplete="tel" hint="We will call you on this number." />
            <x-field label="Address" name="address" autocomplete="street-address" hint="Optional. Helps us plan delivery." />
            <x-field label="How many people need a box?" name="member_count" type="number" min="1" max="20" inputmode="numeric" hint="Optional. One box for each person who takes medicine." />
            <x-field label="Anything else we should know?" name="message" as="textarea" rows="4" hint="Optional. For example: a family member has diabetes." />

            <x-btn type="submit" class="w-full !py-4 !text-lg">Send my request</x-btn>

            <p class="text-center text-sm text-slate-500">
                Already have a login? <a href="{{ route('login') }}" class="font-semibold text-brand-light hover:underline">Log in</a>.
                We only use your details to contact you about SmartMMS.
            </p>
        </form>
    </section>
@endsection
