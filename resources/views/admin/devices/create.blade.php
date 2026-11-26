@extends('layouts.admin')

@section('title', 'New box')
@section('header_sub', 'Add a box to the inventory')

@section('content')
    <form method="POST" action="{{ route('admin.devices.store') }}" class="mx-auto max-w-xl space-y-5 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200" novalidate>
        @csrf

        <x-field label="Serial number" name="serial" :value="$suggestedSerial" required class="font-mono uppercase"
                 hint="Suggested: the next free number. It is printed on the setup sheet." />

        <x-field label="Name" name="name" value="Medicine box" required />

        <x-field label="Number of compartments" name="slot_count" as="select" :value="4" required
                 :options="[1 => '1 compartment', 2 => '2 compartments', 3 => '3 compartments', 4 => '4 compartments (standard)', 5 => '5 compartments', 6 => '6 compartments']" />

        <x-field label="Family (optional)" name="family_id" as="select" :value="$selectedFamily" blank="Keep in stock - assign later"
                 :options="$families->pluck('name', 'id')->all()"
                 hint="You can assign or move the box later." />

        <div class="rounded-xl bg-sky-50 p-4 text-base text-sky-900">
            After you save, the <strong>device token</strong> is shown once. Copy it or print the setup sheet right away.
        </div>

        <div class="flex flex-wrap gap-3">
            <x-btn type="submit">Create box</x-btn>
            <x-btn :href="route('admin.devices.index')" variant="ghost">Cancel</x-btn>
        </div>
    </form>
@endsection
