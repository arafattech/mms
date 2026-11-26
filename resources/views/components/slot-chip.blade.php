{{-- Compartment chip. The prop is called "number" because "slot" is reserved by Blade components. --}}
@props(['number' => null])

@php
    $colors = [
        1 => 'bg-sky-600',
        2 => 'bg-emerald-600',
        3 => 'bg-orange-500',
        4 => 'bg-violet-600',
        5 => 'bg-pink-600',
        6 => 'bg-teal-600',
    ];
    $compartment = (int) $number;
@endphp

@if ($compartment > 0)
    <span {{ $attributes->merge(['class' => 'inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-bold text-white '.($colors[$compartment] ?? 'bg-slate-600')]) }}>Slot {{ $compartment }}</span>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center whitespace-nowrap rounded-full bg-slate-200 px-2.5 py-1 text-xs font-bold text-slate-600']) }}>No slot</span>
@endif
