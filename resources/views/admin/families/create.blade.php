@extends('layouts.admin')

@section('title', 'New family')
@section('header_sub', 'Create the account and the owner login')

@section('content')
    <form method="POST" action="{{ route('admin.families.store') }}" class="mx-auto max-w-2xl space-y-6" novalidate>
        @csrf

        <section class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">Family</h2>
            <x-field label="Family name" name="family_name" required placeholder="Rahman Family" />
            <x-field label="Phone" name="phone" type="tel" />
            <x-field label="Address" name="address" />
            <x-field label="Internal notes" name="notes" as="textarea" hint="Only the company sees this." />
        </section>

        <section class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">Owner login</h2>
            <x-field label="Owner name" name="owner_name" required />
            <x-field label="Owner email" name="owner_email" type="email" required autocomplete="off" />
            <x-field label="Temporary password" name="password" :value="$suggestedPassword" class="font-mono"
                     hint="A password was made for you. You can type another one. The owner must change it at first login." />
        </section>

        <div class="flex flex-wrap gap-3">
            <x-btn type="submit">Create family</x-btn>
            <x-btn :href="route('admin.families.index')" variant="ghost">Cancel</x-btn>
        </div>
    </form>
@endsection
