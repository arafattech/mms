@props(['tone' => 'gray'])

@php
    $tones = [
        'green' => 'bg-green-100 text-green-800 ring-green-600/30',
        'amber' => 'bg-amber-100 text-amber-900 ring-amber-600/30',
        'red' => 'bg-red-100 text-red-800 ring-red-600/30',
        'blue' => 'bg-sky-100 text-sky-800 ring-sky-600/30',
        'brand' => 'bg-brand text-white ring-brand',
        'gray' => 'bg-slate-100 text-slate-700 ring-slate-500/20',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset '.($tones[$tone] ?? $tones['gray'])]) }}>{{ $slot }}</span>
