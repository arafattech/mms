@extends('layouts.admin')

@section('title', 'Activity log')
@section('header_sub', 'Who did what')

@section('content')
    <form method="GET" action="{{ route('admin.activity.index') }}" class="mb-4 flex flex-col gap-2 sm:flex-row">
        <select name="group" class="rounded-xl border border-slate-300 bg-white px-4 py-3 text-base focus:border-brand-light focus:outline-none focus:ring-2 focus:ring-brand-light/30">
            <option value="all">All activity</option>
            @foreach (\App\Models\ActivityLog::GROUPS as $key => $label)
                <option value="{{ $key }}" @selected($group === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <input type="search" name="q" value="{{ $search }}" placeholder="Family name"
               class="w-full max-w-sm rounded-xl border border-slate-300 bg-white px-4 py-3 text-base focus:border-brand-light focus:outline-none focus:ring-2 focus:ring-brand-light/30">
        <x-btn type="submit" variant="secondary">Filter</x-btn>
    </form>

    <p class="mb-3 text-sm text-slate-500">For privacy the company sees that a medicine or dose time changed, never which one.</p>

    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
        <table class="min-w-full text-left text-base">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="px-4 py-3 font-semibold">When</th>
                    <th class="px-4 py-3 font-semibold">What</th>
                    <th class="hidden px-4 py-3 font-semibold md:table-cell">Family</th>
                    <th class="hidden px-4 py-3 font-semibold md:table-cell">By</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-600">{{ \App\Support\Display::dateTime($log->created_at) }}</td>
                        <td class="px-4 py-3">
                            <div class="font-semibold">{{ $log->label() }}</div>
                            @if ($log->companyDetails() !== '')
                                <div class="text-sm text-slate-500">{{ $log->companyDetails() }}</div>
                            @endif
                            <div class="text-sm text-slate-500 md:hidden">{{ $log->family?->name }} · {{ $log->user?->name ?? 'System' }}</div>
                        </td>
                        <td class="hidden px-4 py-3 md:table-cell">
                            @if ($log->family)
                                <a href="{{ route('admin.families.show', $log->family) }}" class="hover:underline">{{ $log->family->name }}</a>
                            @else
                                -
                            @endif
                        </td>
                        <td class="hidden px-4 py-3 md:table-cell">{{ $log->user?->name ?? 'System' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Nothing logged yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
