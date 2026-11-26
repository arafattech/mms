{{-- Member pills (when the family has several diabetic members) and the three tabs. $active = overview | glucose | insulin --}}
@php
    $tabs = [
        'overview' => ['Overview', route('diabetes.show', $member)],
        'glucose' => ['Glucose log', route('diabetes.glucose', $member)],
        'insulin' => ['Insulin schedule', route('diabetes.insulin', $member)],
    ];
@endphp

@if ($members->count() > 1)
    <div class="mb-3 flex flex-wrap gap-2">
        @foreach ($members as $person)
            <a href="{{ route('diabetes.show', $person) }}"
               class="flex items-center gap-2 rounded-full px-4 py-2 text-base font-semibold {{ $person->id === $member->id ? 'bg-brand text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50' }}">
                <span class="h-3 w-3 rounded-full ring-2 ring-white" style="background-color: {{ $person->color }}"></span>{{ $person->name }}
            </a>
        @endforeach
    </div>
@endif

<div class="mb-5 flex gap-1 overflow-x-auto rounded-2xl bg-white p-1.5 shadow-sm ring-1 ring-slate-200" role="tablist">
    @foreach ($tabs as $key => [$label, $url])
        <a href="{{ $url }}" role="tab" @if ($active === $key) aria-selected="true" @endif
           class="whitespace-nowrap rounded-xl px-4 py-3 text-base font-semibold {{ $active === $key ? 'bg-brand text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $label }}</a>
    @endforeach
</div>

@include('family.diabetes.partials.disclaimer')
