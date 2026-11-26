@extends($layout)

@section('title', 'Change password')

@section('content')
    <div class="mx-auto max-w-lg">
        @if ($forced)
            <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900">
                You are using a temporary password. Please choose your own password to continue.
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4 rounded-2xl bg-white p-6 shadow ring-1 ring-slate-200" novalidate>
            @csrf
            @method('PUT')

            <div>
                <label for="current_password" class="mb-1 block text-base font-semibold">Current password</label>
                <x-password-input name="current_password" autocomplete="current-password"
                class="w-full rounded-xl border border-slate-300 px-4 py-3 pr-20 text-lg focus:border-brand-light focus:outline-none focus:ring-2 focus:ring-brand-light/30 @error('current_password') border-red-500 @enderror" />
                @error('current_password')
                    <p class="mt-1 text-base font-medium text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-1 block text-base font-semibold">New password</label>
                <x-password-input name="password" autocomplete="new-password"
                class="w-full rounded-xl border border-slate-300 px-4 py-3 pr-20 text-lg focus:border-brand-light focus:outline-none focus:ring-2 focus:ring-brand-light/30 @error('password') border-red-500 @enderror" />
                <p class="mt-1 text-sm text-slate-500">At least 8 characters.</p>
                @error('password')
                    <p class="mt-1 text-base font-medium text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="mb-1 block text-base font-semibold">Type the new password again</label>
                <x-password-input name="password_confirmation" autocomplete="new-password"
                class="w-full rounded-xl border border-slate-300 px-4 py-3 pr-20 text-lg focus:border-brand-light focus:outline-none focus:ring-2 focus:ring-brand-light/30" />
            </div>

            <button type="submit" class="w-full rounded-xl bg-brand px-4 py-4 text-lg font-bold text-white shadow hover:bg-brand-light">
                Save new password
            </button>
        </form>
    </div>
@endsection
