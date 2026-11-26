@props([
    'label',
    'name',
    'type' => 'text',
    'as' => 'input',
    'value' => null,
    'options' => [],
    'blank' => null,
    'hint' => null,
    'required' => false,
    'rows' => 3,
])

@php
    $current = old($name, $value);
    $class = 'w-full rounded-xl border bg-white px-4 py-3 text-lg focus:border-brand-light focus:outline-none focus:ring-2 focus:ring-brand-light/30 '
        .($errors->has($name) ? 'border-red-500' : 'border-slate-300');
@endphp

<div>
    <label for="{{ $name }}" class="mb-1 block text-base font-semibold">
        {{ $label }}@if ($required)<span class="text-red-600"> *</span>@endif
    </label>

    @if ($as === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" {{ $attributes->merge(['class' => $class]) }}>{{ $current }}</textarea>
    @elseif ($as === 'select')
        <select id="{{ $name }}" name="{{ $name }}" {{ $attributes->merge(['class' => $class]) }}>
            @if ($blank !== null)
                <option value="">{{ $blank }}</option>
            @endif
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $current }}" {{ $attributes->merge(['class' => $class]) }}>
    @endif

    @if ($hint)
        <p class="mt-1 text-sm text-slate-500">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="mt-1 text-base font-medium text-red-700">{{ $message }}</p>
    @enderror
</div>
