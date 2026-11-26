@extends('layouts.guest')

@section('title', 'Company login')

@section('card_header_class', 'bg-slate-900')

@section('card_header')
    <div class="text-lg font-bold">Company login</div>
    <div class="text-xs text-white/70">SmartMMS staff only</div>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-4" novalidate>
        @csrf

        <div>
            <label for="email" class="mb-1 block text-base font-semibold">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   class="w-full rounded-xl border border-slate-300 px-4 py-3 text-lg focus:border-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-400/40 @error('email') border-red-500 @enderror">
            @error('email')
                <p class="mt-1 text-base font-medium text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="mb-1 block text-base font-semibold">Password</label>
            <x-password-input name="password" autocomplete="current-password"
                class="w-full rounded-xl border border-slate-300 px-4 py-3 pr-20 text-lg focus:border-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-400/40 @error('password') border-red-500 @enderror" />
            @error('password')
                <p class="mt-1 text-base font-medium text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="w-full rounded-xl bg-slate-900 px-4 py-4 text-lg font-bold text-white shadow hover:bg-slate-700">
            Log in
        </button>
    </form>
@endsection
