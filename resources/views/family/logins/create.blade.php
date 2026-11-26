@extends('layouts.app')

@section('title', 'Add a login')
@section('header_sub', 'For a relative')

@section('content')
    <form method="POST" action="{{ route('logins.store') }}" class="mx-auto max-w-xl space-y-5 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200" novalidate>
        @csrf

        <x-field label="Name" name="name" required autocomplete="off" />
        <x-field label="Email" name="email" type="email" required autocomplete="off" hint="They log in with this email." />
        <x-field label="Temporary password" name="password" :value="$suggestedPassword" class="font-mono"
                 hint="A password was made for you. You can type another one. They must choose their own at the first login." />

        <div class="rounded-xl bg-sky-50 p-4 text-base text-sky-900">
            A relative can add medicines, change dose times and see the history. They cannot add logins, remove members or take a box away.
        </div>

        <div class="flex flex-wrap gap-3">
            <x-btn type="submit" class="!px-8 !py-4 !text-lg">Make the login</x-btn>
            <x-btn :href="route('logins.index')" variant="ghost" class="!py-4">Cancel</x-btn>
        </div>
    </form>
@endsection
