@extends('layouts.guest')

@section('title', 'Log in')

@section('content')
    <h1 class="mb-1 text-2xl font-bold text-brand">Welcome back</h1>
    <p class="mb-5 text-base text-slate-600">Log in to look after your family's medicines.</p>

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4" novalidate>
        @csrf

        <div>
            <label for="email" class="mb-1 block text-base font-semibold">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   class="w-full rounded-xl border border-slate-300 px-4 py-3 text-lg focus:border-brand-light focus:outline-none focus:ring-2 focus:ring-brand-light/30 @error('email') border-red-500 @enderror">
            @error('email')
                <p class="mt-1 text-base font-medium text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="mb-1 block text-base font-semibold">Password</label>
            <x-password-input name="password" autocomplete="current-password"
                class="w-full rounded-xl border border-slate-300 px-4 py-3 pr-20 text-lg focus:border-brand-light focus:outline-none focus:ring-2 focus:ring-brand-light/30 @error('password') border-red-500 @enderror" />
            @error('password')
                <p class="mt-1 text-base font-medium text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="w-full rounded-xl bg-brand px-4 py-4 text-lg font-bold text-white shadow hover:bg-brand-light">
            Log in
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-500">
        No login yet? Ask the SmartMMS team to set up your family account.
    </p>
@endsection
