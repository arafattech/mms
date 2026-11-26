@extends($layout)

@section('title', 'Profile')
@section('header_sub', auth()->user()->email)

@section('content')
    <div class="mx-auto max-w-xl space-y-6">
        <form method="POST" action="{{ route('profile.update') }}" class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200" novalidate>
            @csrf
            @method('PUT')

            <h2 class="text-lg font-bold text-brand">Your details</h2>

            <x-field label="Your name" name="name" :value="auth()->user()->name" required autocomplete="name" />

            <div>
                <div class="mb-1 text-base font-semibold">Email</div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-lg text-slate-600">{{ auth()->user()->email }}</div>
                <p class="mt-1 text-sm text-slate-500">You log in with this email. To change it, call {{ config('smartmms.support_phone') }}.</p>
            </div>

            @if (auth()->user()->family)
                <div>
                    <div class="mb-1 text-base font-semibold">Family</div>
                    <div class="text-lg">{{ auth()->user()->family->name }}
                        <x-chip :tone="auth()->user()->isFamilyOwner() ? 'brand' : 'gray'">{{ auth()->user()->isFamilyOwner() ? 'Owner' : 'Relative' }}</x-chip>
                    </div>
                </div>
            @endif

            <x-btn type="submit">Save</x-btn>
        </form>

        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-brand">Password</h2>
            <p class="mt-1 text-base text-slate-600">Change your password now and then, and never share it.</p>
            <x-btn :href="route('password.change')" variant="secondary" class="mt-3">Change password</x-btn>
        </section>
    </div>
@endsection
