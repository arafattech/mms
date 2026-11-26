@extends('layouts.base')

@section('body')
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-8">
        <a href="{{ route('home') }}" class="mb-6 text-center">
            <span class="block text-3xl font-extrabold tracking-tight text-brand">SmartMMS</span>
            <span class="block text-sm text-slate-500">Smart Medicine Management System</span>
        </a>

        <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-lg ring-1 ring-slate-200">
            @hasSection('card_header')
                <div class="px-6 py-4 text-center text-white @yield('card_header_class', 'bg-brand')">
                    @yield('card_header')
                </div>
            @endif

            <div class="p-6">
                @include('partials.flash')
                @yield('content')
            </div>
        </div>

        @yield('below_card')
    </div>
@endsection
