@extends('layouts.admin')

@section('title', 'Edit '.$device->serial)
@section('header_sub', 'Change the box details')

@section('content')
    <form method="POST" action="{{ route('admin.devices.update', $device) }}" class="mx-auto max-w-xl space-y-5 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200" novalidate>
        @csrf
        @method('PUT')

        <x-field label="Serial number" name="serial" :value="$device->serial" required class="font-mono uppercase"
                 hint="Printed on the setup sheet. Change it only if it was typed wrongly." />

        <x-field label="Name" name="name" :value="$device->name" required />

        <x-field label="Number of compartments" name="slot_count" as="select" :value="$device->slot_count" required
                 :options="[1 => '1 compartment', 2 => '2 compartments', 3 => '3 compartments', 4 => '4 compartments (standard)', 5 => '5 compartments', 6 => '6 compartments']"
                 hint="The box reads the new number at its next check-in." />

        <p class="rounded-xl bg-slate-50 p-4 text-base text-slate-700">
            @if ($device->family)
                This box belongs to <strong>{{ $device->family->name }}</strong>. To move it to another family, use "Assign" on the box page.
            @else
                This box is in stock. Give it to a family on the box page.
            @endif
        </p>

        <div class="flex flex-wrap gap-3">
            <x-btn type="submit">Save</x-btn>
            <x-btn :href="route('admin.devices.show', $device)" variant="ghost">Cancel</x-btn>
        </div>
    </form>
@endsection
