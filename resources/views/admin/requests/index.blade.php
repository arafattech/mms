@extends('layouts.admin')

@section('title', 'Account requests')
@section('header_sub', 'Families asking for an account')

@php
    $tabs = [
        'pending' => 'Waiting',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ];
    $tones = ['pending' => 'amber', 'approved' => 'green', 'rejected' => 'red'];
@endphp

@section('content')
    <div class="mb-4 flex flex-wrap gap-2">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('admin.requests.index', array_filter(['status' => $key, 'q' => $search])) }}"
               class="rounded-full px-4 py-2 text-sm font-semibold {{ $status === $key ? 'bg-brand text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50' }}">
                {{ $label }} ({{ $counts[$key] ?? 0 }})
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.requests.index') }}" class="mb-4 flex gap-2">
        <input type="hidden" name="status" value="{{ $status }}">
        <input type="search" name="q" value="{{ $search }}" placeholder="Search family, name, email or phone"
               class="w-full max-w-md rounded-xl border border-slate-300 bg-white px-4 py-3 text-base focus:border-brand-light focus:outline-none focus:ring-2 focus:ring-brand-light/30">
        <x-btn type="submit" variant="secondary">Search</x-btn>
    </form>

    <div class="space-y-3">
        @forelse ($requests as $item)
            <a href="{{ route('admin.requests.show', $item) }}" class="block rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 hover:ring-brand-light">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <div class="text-lg font-bold text-brand">{{ $item->family_name }}</div>
                        <div class="text-base text-slate-700">{{ $item->contact_name }} · {{ $item->phone }}</div>
                        <div class="text-sm text-slate-500">{{ $item->email }}</div>
                    </div>
                    <div class="text-right">
                        <x-chip :tone="$tones[$item->status]">{{ ucfirst($item->status) }}</x-chip>
                        <div class="mt-1 text-sm text-slate-500">{{ \App\Support\Display::dateTime($item->created_at) }}</div>
                    </div>
                </div>
            </a>
        @empty
            <div class="rounded-2xl bg-white p-8 text-center text-slate-500 shadow-sm ring-1 ring-slate-200">No requests here.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $requests->links() }}</div>
@endsection
