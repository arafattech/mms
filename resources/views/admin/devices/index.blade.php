@extends('layouts.admin')

@section('title', 'Boxes (inventory)')
@section('header_sub', 'All medicine boxes')

@php
    $filters = [
        'all' => 'All',
        'stock' => 'In stock',
        'assigned' => 'Assigned',
        'online' => 'Online',
        'offline' => 'Offline',
    ];
@endphp

@section('content')
    @if ($addressWarning = \App\Support\WebsiteAddress::warning())
        <div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-base text-amber-900">
            <strong>Check before you give this box to a family:</strong> {{ $addressWarning }}
        </div>
    @endif

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('admin.devices.index') }}" class="flex flex-1 gap-2">
            <input type="hidden" name="status" value="{{ $filter }}">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search serial, name or family"
                   class="w-full max-w-md rounded-xl border border-slate-300 bg-white px-4 py-3 text-base focus:border-brand-light focus:outline-none focus:ring-2 focus:ring-brand-light/30">
            <x-btn type="submit" variant="secondary">Search</x-btn>
        </form>
        <x-btn :href="route('admin.devices.create')">+ New box</x-btn>
    </div>

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach ($filters as $key => $label)
            <a href="{{ route('admin.devices.index', array_filter(['status' => $key, 'q' => $search])) }}"
               class="rounded-full px-4 py-2 text-sm font-semibold {{ $filter === $key ? 'bg-brand text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
        <table class="min-w-full text-left text-base">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="px-4 py-3 font-semibold">Serial</th>
                    <th class="px-4 py-3 font-semibold">Family</th>
                    <th class="hidden px-4 py-3 font-semibold md:table-cell">Compartments</th>
                    <th class="hidden px-4 py-3 font-semibold lg:table-cell">Firmware</th>
                    <th class="px-4 py-3 font-semibold">Status</th>
                    <th class="px-4 py-3 text-right font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($devices as $device)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.devices.show', $device) }}" class="font-bold text-brand hover:underline">{{ $device->serial }}</a>
                            <div class="text-sm text-slate-500">{{ $device->name }}</div>
                        </td>
                        <td class="px-4 py-3">
                            @if ($device->family)
                                <a href="{{ route('admin.families.show', $device->family) }}" class="hover:underline">{{ $device->family->name }}</a>
                                <div class="text-sm text-slate-500">{{ $device->member_id ? 'given to a member' : 'no member yet' }}</div>
                            @else
                                <x-chip tone="gray">In stock</x-chip>
                            @endif
                        </td>
                        <td class="hidden px-4 py-3 md:table-cell">{{ $device->slot_count }}</td>
                        <td class="hidden px-4 py-3 lg:table-cell">{{ $device->fw_version ?: '-' }}</td>
                        <td class="px-4 py-3">
                            <x-box-status :device="$device" />
                            @if ($device->temp_alarm)
                                <x-chip tone="red" class="mt-1">Temperature alarm</x-chip>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap justify-end gap-2">
                                <x-btn :href="route('admin.devices.edit', $device)" variant="secondary" size="sm">Edit</x-btn>
                                <form method="POST" action="{{ route('admin.devices.destroy', $device) }}"
                                      onsubmit="return confirm('{{ $device->family ? 'Box '.$device->serial.' belongs to '.addslashes($device->family->name).'. Delete it for good? The family loses this box.' : 'Delete box '.$device->serial.' for good?' }}')">
                                    @csrf
                                    @method('DELETE')
                                    <x-btn type="submit" variant="danger" size="sm">Delete</x-btn>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No boxes found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $devices->links() }}</div>
@endsection
