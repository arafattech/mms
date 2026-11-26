@extends('layouts.admin')

@section('title', 'Edit '.$family->name)
@section('header_sub', 'Family details')

@section('content')
    <form method="POST" action="{{ route('admin.families.update', $family) }}" class="mx-auto max-w-2xl space-y-6" novalidate>
        @csrf
        @method('PUT')

        <section class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">Family</h2>
            <x-field label="Family name" name="family_name" :value="$family->name" required />
            <x-field label="Phone" name="phone" type="tel" :value="$family->phone" />
            <x-field label="Address" name="address" :value="$family->address" />
            <x-field label="Internal notes" name="notes" as="textarea" :value="$family->notes" hint="Only the company sees this." />
        </section>

        <section class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">Owner login</h2>
            <x-field label="Owner name" name="owner_name" :value="$owner?->name" required />
            <x-field label="Owner email" name="owner_email" type="email" :value="$owner?->email" required />
            <p class="text-sm text-slate-500">To change the password use "Reset owner password" on the family page.</p>
        </section>

        <div class="flex flex-wrap gap-3">
            <x-btn type="submit">Save</x-btn>
            <x-btn :href="route('admin.families.show', $family)" variant="ghost">Cancel</x-btn>
        </div>
    </form>
@endsection
