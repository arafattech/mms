@extends('layouts.admin')

@section('title', 'Families')
@section('header_sub', 'Customer accounts')

@section('content')
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('admin.families.index') }}" class="flex flex-1 gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search name, phone or email"
                   class="w-full max-w-md rounded-xl border border-slate-300 bg-white px-4 py-3 text-base focus:border-brand-light focus:outline-none focus:ring-2 focus:ring-brand-light/30">
            <x-btn type="submit" variant="secondary">Search</x-btn>
            @if ($search !== '')
                <x-btn :href="route('admin.families.index')" variant="ghost">Clear</x-btn>
            @endif
        </form>
        <x-btn :href="route('admin.families.create')">+ New family</x-btn>
    </div>

    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
        <table class="min-w-full text-left text-base">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="px-4 py-3 font-semibold">Family</th>
                    <th class="hidden px-4 py-3 font-semibold md:table-cell">Owner</th>
                    <th class="px-4 py-3 font-semibold">Members</th>
                    <th class="px-4 py-3 font-semibold">Boxes</th>
                    <th class="px-4 py-3 font-semibold">Status</th>
                    <th class="px-4 py-3 text-right font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($families as $family)
                    @php($online = $family->devices->filter(fn ($device) => $device->isOnline())->count())
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.families.show', $family) }}" class="font-bold text-brand hover:underline">{{ $family->name }}</a>
                            <div class="text-sm text-slate-500">{{ $family->phone }}</div>
                        </td>
                        <td class="hidden px-4 py-3 md:table-cell">
                            {{ $family->owner?->name ?? '-' }}
                            <div class="text-sm text-slate-500">{{ $family->owner?->email }}</div>
                        </td>
                        <td class="px-4 py-3">{{ $family->members_count }}</td>
                        <td class="px-4 py-3">
                            {{ $family->devices->count() }}
                            @if ($family->devices->count() > 0)
                                <span class="block text-sm {{ $online === $family->devices->count() ? 'text-green-700' : 'text-amber-700' }}">{{ $online }} online</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($family->active)
                                <x-chip tone="green">Active</x-chip>
                            @else
                                <x-chip tone="red">Switched off</x-chip>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap justify-end gap-2">
                                <x-btn :href="route('admin.families.show', $family)" variant="ghost" size="sm">View</x-btn>
                                <x-btn :href="route('admin.families.edit', $family)" variant="secondary" size="sm">Edit</x-btn>
                                <form method="POST" action="{{ route('admin.families.destroy', $family) }}"
                                      onsubmit="var n = prompt('This deletes the family, its logins, members, medicines and history for good. Boxes go back to stock.\n\nType the family name to continue:\n{{ addslashes($family->name) }}'); if (n === null) { return false; } this.confirm_name.value = n; return true;">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="confirm_name" value="">
                                    <x-btn type="submit" variant="danger" size="sm">Delete</x-btn>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No families found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $families->links() }}</div>
@endsection
