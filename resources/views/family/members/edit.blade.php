@extends('layouts.app')

@section('title', 'Edit '.$member->name)
@section('header_sub', 'Member details')

@section('content')
    <form method="POST" action="{{ route('members.update', $member) }}" class="mx-auto max-w-2xl" novalidate>
        @csrf
        @method('PUT')

        @include('family.members._form')

        <div class="mt-6 flex flex-wrap gap-3">
            <x-btn type="submit" class="!px-8 !py-4 !text-lg">Save</x-btn>
            <x-btn :href="route('members.index')" variant="ghost" class="!py-4">Cancel</x-btn>
        </div>
    </form>
@endsection
