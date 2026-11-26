@props(['label', 'value', 'sub' => null, 'tone' => 'brand', 'href' => null])

@php
    $tones = [
        'brand' => 'text-brand',
        'green' => 'text-green-700',
        'amber' => 'text-amber-700',
        'red' => 'text-red-700',
        'gray' => 'text-slate-600',
    ];
    $class = 'block rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $class.' hover:ring-brand-light']) }}>
@else
    <div {{ $attributes->merge(['class' => $class]) }}>
@endif
        <div class="text-sm font-medium text-slate-500">{{ $label }}</div>
        <div class="mt-1 text-3xl font-extrabold {{ $tones[$tone] ?? $tones['brand'] }}">{{ $value }}</div>
        @if ($sub)
            <div class="mt-1 text-sm text-slate-500">{{ $sub }}</div>
        @endif
@if ($href)
    </a>
@else
    </div>
@endif
