@extends('layouts.base')

@section('title', $heading)

@section('body')
    @php
        $user = auth()->check() ? auth()->user() : null;
        $homeUrl = $user ? $user->homeUrl() : route('home');
        $homeLabel = $user ? 'Go to my home page' : 'Go to the start page';
    @endphp

    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10 text-center">
        <div class="w-full max-w-md rounded-2xl bg-white p-8 shadow-lg ring-1 ring-slate-200">
            <div class="text-6xl" aria-hidden="true">{{ $icon }}</div>
            <div class="mt-2 text-sm font-semibold uppercase tracking-wide text-slate-400">Error {{ $code }}</div>
            <h1 class="mt-1 text-2xl font-bold text-brand">{{ $heading }}</h1>
            <p class="mt-3 text-base text-slate-600">{{ $text }}</p>

            <div class="mt-6 flex flex-col gap-3">
                <a href="{{ $homeUrl }}" class="rounded-xl bg-brand px-6 py-4 text-lg font-bold text-white shadow hover:bg-brand-light">{{ $homeLabel }}</a>
                <button type="button" onclick="history.length > 1 ? history.back() : (location.href = '{{ $homeUrl }}')"
                        class="rounded-xl border border-slate-300 bg-white px-6 py-3 text-base font-semibold text-slate-700 hover:bg-slate-50">
                    Go back
                </button>
            </div>

            <p class="mt-6 text-sm text-slate-500">
                Need help? Call {{ config('smartmms.support_phone', 'our support team') }}.
            </p>
        </div>
    </div>
@endsection
