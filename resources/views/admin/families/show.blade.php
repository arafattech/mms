@extends('layouts.admin')

@section('title', $family->name)
@section('header_sub', 'Family account')

@section('content')
    @include('partials.credentials-card')

    <div class="mb-5 flex flex-wrap items-center gap-3">
        @if ($family->active)
            <x-chip tone="green">Active</x-chip>
        @else
            <x-chip tone="red">Switched off - logins and boxes are blocked</x-chip>
        @endif

        <div class="ml-auto flex flex-wrap gap-2">
            <x-btn :href="route('admin.families.edit', $family)" variant="secondary" size="sm">Edit</x-btn>

            <form method="POST" action="{{ route('admin.families.reset-password', $family) }}"
                  onsubmit="return confirm('Make a new temporary password for the owner? Their old password stops working and they are logged out.')">
                @csrf
                <x-btn type="submit" variant="warning" size="sm">Reset owner password</x-btn>
            </form>

            <form method="POST" action="{{ route('admin.families.toggle', $family) }}"
                  onsubmit="return confirm('{{ $family->active ? 'Switch this family off? Nobody in the family can log in and their boxes stop syncing.' : 'Switch this family on again?' }}')">
                @csrf
                @method('PATCH')
                <x-btn type="submit" :variant="$family->active ? 'danger' : 'success'" size="sm">
                    {{ $family->active ? 'Switch off' : 'Switch on' }}
                </x-btn>
            </form>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">Details</h2>
            <dl class="mt-3 space-y-2 text-base">
                <div><dt class="text-sm text-slate-500">Phone</dt><dd>{{ $family->phone ?: '-' }}</dd></div>
                <div><dt class="text-sm text-slate-500">Address</dt><dd>{{ $family->address ?: '-' }}</dd></div>
                <div><dt class="text-sm text-slate-500">Created</dt><dd>{{ \App\Support\Display::date($family->created_at) }}</dd></div>
                <div><dt class="text-sm text-slate-500">Internal notes</dt><dd class="whitespace-pre-line">{{ $family->notes ?: '-' }}</dd></div>
            </dl>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">Logins</h2>
            <ul class="mt-3 divide-y divide-slate-100">
                @foreach ($family->users as $login)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <div>
                            <div class="text-base font-semibold">{{ $login->name }}</div>
                            <div class="text-sm text-slate-500">{{ $login->email }}</div>
                        </div>
                        <div class="flex flex-wrap gap-1">
                            <x-chip tone="{{ $login->isFamilyOwner() ? 'brand' : 'gray' }}">{{ $login->isFamilyOwner() ? 'Owner' : 'Relative' }}</x-chip>
                            @if (! $login->active)<x-chip tone="red">Disabled</x-chip>@endif
                            @if ($login->must_change_password)<x-chip tone="amber">Temporary password</x-chip>@endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 lg:col-span-2">
            <h2 class="text-lg font-bold text-brand">Home Wi-Fi for the boxes</h2>
            <p class="mt-1 text-base text-slate-600">
                Type the Wi-Fi name and password the family gave you. Every box of this family joins it by itself. Only you (the company) can see this password.
            </p>
            <form method="POST" action="{{ route('admin.families.wifi', $family) }}" class="mt-3 grid gap-4 sm:grid-cols-2" novalidate>
                @csrf
                @method('PUT')
                <x-field label="Wi-Fi name" name="wifi_ssid" :value="$family->wifi_ssid" autocomplete="off" hint="Exactly as it shows on a phone. Capital and small letters matter." />
                <div>
                    <label for="wifi_password" class="mb-1 block text-base font-semibold">Wi-Fi password</label>
                    <div class="relative">
                        <input id="wifi_password" name="wifi_password" type="password" value="{{ old('wifi_password', $family->wifi_password) }}" autocomplete="off"
                               class="w-full rounded-xl border bg-white px-4 py-3 pr-20 text-lg focus:border-brand-light focus:outline-none focus:ring-2 focus:ring-brand-light/30 {{ $errors->has('wifi_password') ? 'border-red-500' : 'border-slate-300' }}">
                        <button type="button" aria-pressed="false"
                                class="absolute inset-y-0 right-0 my-1 mr-1 rounded-lg px-3 text-sm font-semibold text-slate-600 hover:bg-slate-100"
                                onclick="var i=document.getElementById('wifi_password'),s=i.type==='password';i.type=s?'text':'password';this.textContent=s?'Hide':'Show';this.setAttribute('aria-pressed',s);">Show</button>
                    </div>
                    <p class="mt-1 text-sm text-slate-500">8 to 63 characters. Leave empty for an open Wi-Fi.</p>
                    @error('wifi_password')<p class="mt-1 text-base font-medium text-red-700">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2 flex flex-wrap items-center gap-3">
                    <x-btn type="submit">Save Wi-Fi</x-btn>
                    <span class="text-sm text-slate-500">
                        @if ($family->hasWifi())
                            Now set: <strong>{{ $family->wifi_ssid }}</strong>. Empty the name and save to remove it.
                        @else
                            Not set yet.
                        @endif
                    </span>
                </div>
            </form>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">Doses in the last 7 days</h2>
            <p class="text-sm text-slate-500">{{ $memberCount }} {{ \Illuminate\Support\Str::plural('member', $memberCount) }}. Numbers only, no medicine details.</p>
            <dl class="mt-3 grid grid-cols-2 gap-3 text-center">
                <div class="rounded-xl bg-green-50 p-3"><dd class="text-2xl font-extrabold text-green-700">{{ $doses['confirmed'] }}</dd><dt class="text-sm text-green-800">Taken</dt></div>
                <div class="rounded-xl bg-red-50 p-3"><dd class="text-2xl font-extrabold text-red-700">{{ $doses['missed'] }}</dd><dt class="text-sm text-red-800">Missed</dt></div>
                <div class="rounded-xl bg-slate-50 p-3"><dd class="text-2xl font-extrabold text-slate-700">{{ $doses['open'] }}</dd><dt class="text-sm text-slate-600">Waiting</dt></div>
                <div class="rounded-xl bg-sky-50 p-3"><dd class="text-2xl font-extrabold text-brand">{{ $doses['rate'] === null ? '-' : $doses['rate'].'%' }}</dd><dt class="text-sm text-sky-900">Taken on time</dt></div>
            </dl>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-brand">Boxes</h2>
                <x-btn :href="route('admin.devices.create', ['family' => $family->id])" variant="secondary" size="sm">+ Add box</x-btn>
            </div>

            <ul class="mt-3 divide-y divide-slate-100">
                @forelse ($family->devices as $box)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <div>
                            <a href="{{ route('admin.devices.show', $box) }}" class="text-base font-bold text-brand hover:underline">{{ $box->serial }}</a>
                            <div class="text-sm text-slate-500">{{ $box->slot_count }} compartments · {{ $box->member_id ? 'given to a member' : 'not given to a member yet' }}</div>
                        </div>
                        <x-box-status :device="$box" />
                    </li>
                @empty
                    <li class="py-3 text-slate-500">No boxes assigned yet.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <section class="mt-6 rounded-2xl border border-red-200 bg-red-50 p-5">
        <h2 class="text-lg font-bold text-red-800">Delete this family</h2>
        <p class="mt-1 text-base text-red-800">
            Removes the logins, members, medicines, dose history and glucose readings of {{ $family->name }} for good. This can not be undone.
            The boxes are not deleted; they go back to stock. If you only want to stop the service, use "Switch off" instead.
        </p>
        <form method="POST" action="{{ route('admin.families.destroy', $family) }}" class="mt-3 flex flex-wrap items-end gap-3"
              onsubmit="return confirm('Delete {{ addslashes($family->name) }} for good?')">
            @csrf
            @method('DELETE')
            <div>
                <label for="confirm_name" class="mb-1 block text-sm font-semibold text-red-900">Type the family name to confirm</label>
                <input id="confirm_name" name="confirm_name" type="text" autocomplete="off" placeholder="{{ $family->name }}"
                       class="w-72 max-w-full rounded-xl border border-red-300 bg-white px-4 py-3 text-base focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-300">
            </div>
            <x-btn type="submit" variant="danger">Delete family</x-btn>
        </form>
    </section>
@endsection
