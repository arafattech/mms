@extends('layouts.shell')

@section('sidebar_class', 'bg-slate-900')
@section('brand_sub', 'Company admin')

@section('nav')
    @include('partials.nav-link', ['route' => 'admin.dashboard', 'match' => 'admin.dashboard', 'icon' => '📊', 'label' => 'Dashboard'])
    @include('partials.nav-link', [
        'route' => 'admin.requests.index',
        'match' => 'admin.requests.*',
        'icon' => '📥',
        'label' => 'Account requests',
        'badge' => \App\Models\RegistrationRequest::query()->where('status', 'pending')->count(),
    ])
    @include('partials.nav-link', ['route' => 'admin.families.index', 'match' => 'admin.families.*', 'icon' => '👪', 'label' => 'Families'])
    @include('partials.nav-link', ['route' => 'admin.devices.index', 'match' => 'admin.devices.*', 'icon' => '📦', 'label' => 'Boxes (inventory)'])
    @include('partials.nav-link', ['route' => 'admin.activity.index', 'match' => 'admin.activity.*', 'icon' => '📝', 'label' => 'Activity log'])

    <div class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wide text-white/60">Account</div>
    @include('partials.nav-link', ['route' => 'profile.edit', 'match' => 'profile.*', 'icon' => '👤', 'label' => 'Profile'])
@endsection
