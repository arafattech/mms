@extends('layouts.admin')

@section('title', 'Approve request')
@section('header_sub', $registrationRequest->family_name)

@section('content')
    <form method="POST" action="{{ route('admin.requests.approve', $registrationRequest) }}" class="mx-auto max-w-2xl space-y-6" novalidate>
        @csrf

        <div class="rounded-xl bg-sky-50 p-4 text-base text-sky-900">
            The details below came from the customer. Check them, change anything that is wrong, then create the account.
        </div>

        <section class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">Family</h2>
            <x-field label="Family name" name="family_name" :value="$registrationRequest->family_name" required />
            <x-field label="Phone" name="phone" type="tel" :value="$registrationRequest->phone" />
            <x-field label="Address" name="address" :value="$registrationRequest->address" />
            <x-field label="Internal notes" name="notes" as="textarea" :value="$registrationRequest->message" hint="Pre-filled with the customer's message. Only the company sees this." />
        </section>

        <section class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">Owner login</h2>
            <x-field label="Owner name" name="owner_name" :value="$registrationRequest->contact_name" required />
            <x-field label="Owner email" name="owner_email" type="email" :value="$registrationRequest->email" required />
            <x-field label="Temporary password" name="password" :value="$suggestedPassword" class="font-mono"
                     hint="A password was made for you. The owner must change it at first login." />
        </section>

        <div class="flex flex-wrap gap-3">
            <x-btn type="submit" variant="success">Create account</x-btn>
            <x-btn :href="route('admin.requests.show', $registrationRequest)" variant="ghost">Cancel</x-btn>
        </div>
    </form>
@endsection
