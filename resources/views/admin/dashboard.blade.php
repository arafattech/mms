@extends('layouts.admin')

@section('title', 'Dashboard')
@section('header_sub', 'Company overview')

@section('content')
    @if ($pendingRequests > 0)
        <a href="{{ route('admin.requests.index') }}" class="mb-5 flex items-center justify-between gap-3 rounded-2xl border-2 border-amber-400 bg-amber-50 p-4 hover:bg-amber-100">
            <div>
                <div class="text-lg font-bold text-amber-900">{{ $pendingRequests }} new account {{ \Illuminate\Support\Str::plural('request', $pendingRequests) }} waiting</div>
                <div class="text-base text-amber-800">Families are waiting to hear from you.</div>
            </div>
            <span class="rounded-xl bg-amber-500 px-4 py-2 font-semibold text-white">Open</span>
        </a>
    @endif

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
        <x-stat label="Families" :value="$familyCount" :sub="$activeFamilyCount.' active'" :href="route('admin.families.index')" />
        <x-stat label="Members" :value="$memberCount" sub="people with a box" />
        <x-stat label="Boxes" :value="$boxCount" :sub="$stockCount.' in stock'" :href="route('admin.devices.index')" />
        <x-stat label="Online now" :value="$onlineCount" :sub="'of '.$assignedCount.' assigned boxes'" :tone="$onlineCount === $assignedCount ? 'green' : 'amber'" :href="route('admin.devices.index', ['status' => 'online'])" />
        <x-stat label="Offline" :value="$assignedCount - $onlineCount" sub="assigned boxes" :tone="$assignedCount - $onlineCount === 0 ? 'green' : 'red'" :href="route('admin.devices.index', ['status' => 'offline'])" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 lg:col-span-2">
            <h2 class="text-lg font-bold text-brand">Boxes that are offline</h2>
            <p class="text-sm text-slate-500">Assigned boxes that did not talk to the website for a while.</p>

            @forelse ($offlineBoxes as $box)
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 p-3">
                    <div>
                        <a href="{{ route('admin.devices.show', $box) }}" class="text-base font-bold text-brand hover:underline">{{ $box->serial }}</a>
                        <div class="text-sm text-slate-600">
                            <a href="{{ route('admin.families.show', $box->family) }}" class="hover:underline">{{ $box->family?->name }}</a>
                        </div>
                    </div>
                    <x-box-status :device="$box" />
                </div>
            @empty
                <div class="mt-3 rounded-xl bg-green-50 p-4 text-base font-medium text-green-800">All assigned boxes are online. 👍</div>
            @endforelse
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">Doses in the last 24 hours</h2>
            <p class="text-sm text-slate-500">Numbers only. The company never sees medicine details.</p>

            <dl class="mt-3 space-y-2 text-base">
                <div class="flex justify-between"><dt>Taken</dt><dd class="font-bold text-green-700">{{ $doses['confirmed'] }}</dd></div>
                <div class="flex justify-between"><dt>Missed</dt><dd class="font-bold text-red-700">{{ $doses['missed'] }}</dd></div>
                <div class="flex justify-between"><dt>Still waiting</dt><dd class="font-bold text-slate-700">{{ $doses['open'] }}</dd></div>
                <div class="flex justify-between border-t pt-2"><dt>Taken on time</dt><dd class="font-bold text-brand">{{ $doses['rate'] === null ? '-' : $doses['rate'].'%' }}</dd></div>
            </dl>
        </section>
    </div>

    <section class="mt-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-bold text-brand">Recent activity</h2>
            <a href="{{ route('admin.activity.index') }}" class="text-sm font-semibold text-brand-light hover:underline">See all</a>
        </div>

        <ul class="mt-3 divide-y divide-slate-100">
            @forelse ($activity as $log)
                <li class="py-2">
                    <div class="text-base font-medium">{{ $log->label() }}@if ($log->family) <span class="font-normal text-slate-500">- {{ $log->family->name }}</span>@endif</div>
                    <div class="text-sm text-slate-500">{{ $log->user?->name ?? 'System' }} · {{ \App\Support\Display::dateTime($log->created_at) }}</div>
                </li>
            @empty
                <li class="py-3 text-slate-500">Nothing yet.</li>
            @endforelse
        </ul>
    </section>
@endsection
