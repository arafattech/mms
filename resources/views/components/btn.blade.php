@props(['variant' => 'primary', 'href' => null, 'type' => 'button', 'size' => 'md'])

@php
    $variants = [
        'primary' => 'bg-brand text-white hover:bg-brand-light',
        'secondary' => 'bg-white text-brand ring-1 ring-inset ring-brand/30 hover:bg-slate-50',
        'success' => 'bg-green-600 text-white hover:bg-green-700',
        'warning' => 'bg-amber-500 text-white hover:bg-amber-600',
        'danger' => 'bg-red-600 text-white hover:bg-red-700',
        'ghost' => 'bg-slate-100 text-slate-700 hover:bg-slate-200',
    ];
    $sizes = [
        'md' => 'px-5 py-3 text-base',
        'sm' => 'px-3 py-2 text-sm',
    ];
    $class = 'inline-flex items-center justify-center gap-2 rounded-xl font-semibold shadow-sm transition '
        .($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</button>
@endif
