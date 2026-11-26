@extends('layouts.shell')

@section('brand_sub', auth()->user()->family?->name)

@section('nav')
    @include('partials.nav-link', ['route' => 'dashboard', 'match' => 'dashboard', 'icon' => '🏠', 'label' => 'Family board'])
    @include('partials.nav-link', ['route' => 'medicines.create', 'match' => 'medicines.create', 'icon' => '➕', 'label' => 'Add medicine'])
    @include('partials.nav-link', ['route' => 'members.index', 'match' => 'members.*', 'icon' => '👪', 'label' => 'Members'])
    @include('partials.nav-link', ['route' => 'medicines.index', 'match' => 'medicines.index', 'icon' => '💊', 'label' => 'Medicines & times'])
    @include('partials.nav-link', ['route' => 'boxes.index', 'match' => 'boxes.*', 'icon' => '📦', 'label' => 'Boxes'])
    @include('partials.nav-link', ['route' => 'history.index', 'match' => 'history.*', 'icon' => '🕘', 'label' => 'History'])

    @if (Route::has('diabetes.index') && auth()->user()->family?->hasDiabeticMember())
        <div class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wide text-white/60">Diabetes</div>
        @include('partials.nav-link', ['route' => 'diabetes.index', 'match' => 'diabetes.*', 'icon' => '🩸', 'label' => 'Diabetes care'])
    @endif

    <div class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wide text-white/60">Account</div>
    @can('viewAny', \App\Models\User::class)
        @include('partials.nav-link', ['route' => 'logins.index', 'match' => 'logins.*', 'icon' => '🔑', 'label' => 'Family logins'])
    @endcan
    @include('partials.nav-link', ['route' => 'profile.edit', 'match' => 'profile.*', 'icon' => '👤', 'label' => 'Profile'])
@endsection
