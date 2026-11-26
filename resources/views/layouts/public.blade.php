@extends('layouts.base')

@section('body')
    @php
        $links = [
            ['home', 'Home'],
            ['site.how', 'How it works'],
            ['site.why', 'Why SmartMMS'],
            ['site.support', 'Support'],
            ['site.faq', 'FAQ'],
        ];
        $user = auth()->user();
        $whatsappDigits = preg_replace('/\D+/', '', (string) config('smartmms.support_whatsapp'));
    @endphp

    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-6xl items-center gap-4 px-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2">
                <span class="text-2xl" aria-hidden="true">💊</span>
                <span class="text-xl font-extrabold tracking-tight text-brand">{{ config('smartmms.company_name') }}</span>
            </a>

            <nav class="ml-6 hidden items-center gap-1 md:flex" aria-label="Main">
                @foreach ($links as [$name, $label])
                    <a href="{{ route($name) }}" class="rounded-lg px-3 py-2 text-base font-medium {{ request()->routeIs($name) ? 'bg-brand/10 text-brand' : 'text-slate-700 hover:bg-slate-100' }}">{{ $label }}</a>
                @endforeach
            </nav>

            <div class="ml-auto hidden items-center gap-2 md:flex">
                @if ($user)
                    <x-btn :href="$user->homeUrl()" size="sm">Go to my dashboard</x-btn>
                @else
                    <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 text-base font-semibold text-brand hover:bg-slate-100">Log in</a>
                    <x-btn :href="route('site.request')" size="sm">Request account</x-btn>
                @endif
            </div>

            <button type="button" id="publicMenuButton" class="ml-auto rounded-lg p-2 text-2xl leading-none text-brand hover:bg-slate-100 md:hidden" aria-label="Open menu" aria-expanded="false" aria-controls="publicMenu">&#9776;</button>
        </div>

        <div id="publicMenu" class="hidden border-t border-slate-200 bg-white px-4 pb-4 md:hidden">
            <nav class="flex flex-col gap-1 pt-2" aria-label="Mobile">
                @foreach ($links as [$name, $label])
                    <a href="{{ route($name) }}" class="rounded-xl px-3 py-3 text-lg font-medium {{ request()->routeIs($name) ? 'bg-brand/10 text-brand' : 'text-slate-700' }}">{{ $label }}</a>
                @endforeach
            </nav>
            <div class="mt-3 flex flex-col gap-2">
                @if ($user)
                    <x-btn :href="$user->homeUrl()">Go to my dashboard</x-btn>
                @else
                    <x-btn :href="route('site.request')">Request account</x-btn>
                    <x-btn :href="route('login')" variant="secondary">Log in</x-btn>
                @endif
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="mt-16 bg-brand text-white">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 md:grid-cols-3">
            <div>
                <div class="text-xl font-extrabold">💊 {{ config('smartmms.company_name') }}</div>
                <p class="mt-2 text-base text-white/80">One dashboard for the whole family's medicines. Smart boxes remind each person at the right time.</p>
            </div>

            <div>
                <div class="text-sm font-semibold uppercase tracking-wide text-white/60">Talk to a person</div>
                <ul class="mt-2 space-y-1 text-base">
                    <li>📞 <a class="hover:underline" href="tel:{{ preg_replace('/[^0-9+]/', '', (string) config('smartmms.support_phone')) }}">{{ config('smartmms.support_phone') }}</a></li>
                    <li>💬 <a class="hover:underline" href="https://wa.me/{{ $whatsappDigits }}" rel="noopener">WhatsApp {{ config('smartmms.support_whatsapp') }}</a></li>
                    <li>✉️ <a class="hover:underline" href="mailto:{{ config('smartmms.support_email') }}">{{ config('smartmms.support_email') }}</a></li>
                    <li class="text-white/70">🕘 {{ config('smartmms.support_hours') }}</li>
                </ul>
            </div>

            <div>
                <div class="text-sm font-semibold uppercase tracking-wide text-white/60">Explore</div>
                <ul class="mt-2 space-y-1 text-base">
                    @foreach ($links as [$name, $label])
                        <li><a class="hover:underline" href="{{ route($name) }}">{{ $label }}</a></li>
                    @endforeach
                    <li><a class="hover:underline" href="{{ route('site.request') }}">Request an account</a></li>
                    <li><a class="hover:underline" href="{{ route('login') }}">Log in</a></li>
                </ul>
            </div>
        </div>

        <div class="border-t border-white/15">
            <p class="mx-auto max-w-6xl px-4 py-4 text-sm text-white/70">
                {{ config('smartmms.company_name') }} is a reminder and logging tool. It is not a medical device and does not give medical advice.
                Always follow your doctor's prescription.
            </p>
        </div>
    </footer>
@endsection

@push('scripts')
    <script>
        (function () {
            var button = document.getElementById('publicMenuButton');
            var menu = document.getElementById('publicMenu');
            if (!button || !menu) { return; }
            button.addEventListener('click', function () {
                var open = menu.classList.toggle('hidden') === false;
                button.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        })();
    </script>
@endpush
