@extends('layouts.app')

@section('title', 'Edit reading')
@section('header_sub', $member->name)

@section('content')
    @include('family.diabetes.partials.disclaimer')

    <form method="POST" action="{{ route('glucose.update', $reading) }}" class="mx-auto max-w-2xl space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200" novalidate>
        @csrf
        @method('PUT')

        @include('family.glucose.partials.form')

        <div class="flex flex-wrap gap-3 pt-2">
            <x-btn type="submit" class="!px-8 !py-4 !text-lg">Save</x-btn>
            <x-btn :href="route('diabetes.glucose', $member)" variant="ghost" class="!py-4">Cancel</x-btn>
        </div>
    </form>
@endsection
