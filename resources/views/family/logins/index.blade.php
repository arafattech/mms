@extends('layouts.app')

@section('title', 'Family logins')
@section('header_sub', 'Who can use this account')

@section('content')
    @include('partials.credentials-card')

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <p class="max-w-xl text-base text-slate-600">
            Give your relatives their own login. They can add medicines and see the history. Only you can make logins, remove members and take a box away.
        </p>
        <x-btn :href="route('logins.create')">+ Add a login</x-btn>
    </div>

    <div class="space-y-3">
        @foreach ($logins as $login)
            <article class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 {{ $login->active ? '' : 'opacity-75' }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold leading-tight">{{ $login->name }}</h2>
                        <div class="break-all text-sm text-slate-500">{{ $login->email }}</div>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        @if ($login->isFamilyOwner())
                            <x-chip tone="brand">Owner</x-chip>
                            @if ($login->is(auth()->user()))<x-chip tone="gray">You</x-chip>@endif
                        @else
                            <x-chip tone="gray">Relative</x-chip>
                        @endif
                        @unless ($login->active)<x-chip tone="red">Switched off</x-chip>@endunless
                        @if ($login->must_change_password)<x-chip tone="amber">Has not chosen a password yet</x-chip>@endif
                    </div>
                </div>

                @can('update', $login)
                    <div class="mt-3 flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('logins.reset', $login) }}"
                              onsubmit="return confirm('Make a new temporary password for {{ e($login->name) }}? Their old password stops working and they are logged out.')">
                            @csrf
                            <x-btn type="submit" variant="warning" size="sm">New temporary password</x-btn>
                        </form>

                        <form method="POST" action="{{ route('logins.toggle', $login) }}"
                              onsubmit="return confirm('{{ $login->active ? 'Switch off '.e($login->name).'? They are logged out at once and cannot log in.' : 'Let '.e($login->name).' log in again?' }}')">
                            @csrf
                            @method('PATCH')
                            <x-btn type="submit" :variant="$login->active ? 'danger' : 'success'" size="sm">{{ $login->active ? 'Switch off' : 'Switch on' }}</x-btn>
                        </form>
                    </div>
                @endcan
            </article>
        @endforeach
    </div>
@endsection
