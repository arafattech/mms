@extends('layouts.app')

@section('title', 'Members')
@section('header_sub', 'People who take medicine')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <p class="text-base text-slate-600">Each person has their own box. Add the people in your family here.</p>
        @can('create', \App\Models\Member::class)
            <x-btn :href="route('members.create')">+ Add member</x-btn>
        @endcan
    </div>

    <div class="space-y-3">
        @forelse ($members as $member)
            <article class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="h-5 w-5 shrink-0 rounded-full" style="background-color: {{ $member->color }}" aria-hidden="true"></span>
                        <div>
                            <h2 class="text-xl font-bold leading-tight">{{ $member->name }}</h2>
                            <div class="text-sm text-slate-500">
                                {{ $member->relation ? ucfirst($member->relation) : 'Family member' }}@if ($member->age !== null), {{ $member->age }} years @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        @if ($member->isDiabetic())
                            <x-chip tone="blue">🩸 Diabetic ({{ str_replace('type', 'type ', $member->diabetes_type) }})</x-chip>
                        @else
                            <x-chip tone="gray">General</x-chip>
                        @endif

                        @if ($member->device)
                            <x-chip tone="brand">📦 {{ $member->device->serial }} · {{ $member->device->slot_count }} slots</x-chip>
                            <x-box-status :device="$member->device" />
                        @else
                            <x-chip tone="amber">No box yet</x-chip>
                        @endif
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap gap-2">
                    @can('update', $member)
                        <x-btn :href="route('members.edit', $member)" variant="secondary" size="sm">Edit</x-btn>
                    @endcan

                    @can('delete', $member)
                        <form method="POST" action="{{ route('members.destroy', $member) }}"
                              onsubmit="return confirm('Remove {{ e($member->name) }}? Their medicines, dose times and history are deleted for good. Their box becomes free.')">
                            @csrf
                            @method('DELETE')
                            <x-btn type="submit" variant="danger" size="sm">Remove</x-btn>
                        </form>
                    @endcan
                </div>
            </article>
        @empty
            <div class="rounded-2xl bg-white p-8 text-center shadow-sm ring-1 ring-slate-200">
                <div class="text-5xl" aria-hidden="true">👪</div>
                <h2 class="mt-3 text-xl font-bold text-brand">No members yet</h2>
                <p class="mt-1 text-base text-slate-600">Add the first person who takes medicine.</p>
                <x-btn :href="route('members.create')" class="mt-4">+ Add member</x-btn>
            </div>
        @endforelse
    </div>
@endsection
