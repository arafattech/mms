{{-- One-time login details (flash data "credentials"). Gone after the next page load. --}}
@if (session('credentials'))
    @php
        $c = session('credentials');
        $message = "Hello {$c['name']},\n"
            .($c['intro'] ?? 'Your SmartMMS family account is ready.')."\n\n"
            ."Website: {$c['login_url']}\n"
            ."Email: {$c['email']}\n"
            ."Temporary password: {$c['password']}\n\n"
            .'You will be asked to choose your own password when you log in.';
    @endphp

    <div class="no-print mb-5 rounded-2xl border-2 border-amber-400 bg-amber-50 p-5">
        <h2 class="text-lg font-bold text-amber-900">Login details - shown only once</h2>
        <p class="mt-1 text-base text-amber-900">
            Send these details to {{ $c['name'] }} now (phone, WhatsApp or in person).
            The password cannot be shown again. If it is lost, use "Reset owner password" to make a new one.
        </p>

        <dl class="mt-4 grid gap-3 sm:grid-cols-2">
            <div>
                <dt class="text-sm font-medium text-amber-800">Family</dt>
                <dd class="text-base font-semibold">{{ $c['family'] }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-amber-800">Login page</dt>
                <dd class="break-all text-base font-semibold">{{ $c['login_url'] }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-amber-800">Email</dt>
                <dd class="break-all text-base font-semibold">{{ $c['email'] }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-amber-800">Temporary password</dt>
                <dd class="font-mono text-2xl font-bold tracking-wider">{{ $c['password'] }}</dd>
            </div>
        </dl>

        <label for="credentialsMessage" class="mt-4 block text-sm font-medium text-amber-800">Ready-to-send message</label>
        <textarea id="credentialsMessage" readonly rows="8" class="mt-1 w-full rounded-xl border border-amber-300 bg-white p-3 font-mono text-sm">{{ $message }}</textarea>
        <x-btn variant="warning" class="mt-3" data-copy="#credentialsMessage">Copy message</x-btn>
    </div>
@endif
