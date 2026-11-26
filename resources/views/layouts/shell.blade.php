@extends('layouts.base')

@section('styles')
    #sidebar { transform: translateX(-100%); transition: transform .2s ease; }
    body.nav-open #sidebar { transform: none; }
    #overlay { display: none; }
    body.nav-open #overlay { display: block; }
    @media (min-width: 768px) {
        #sidebar { transform: none; }
        #main { margin-left: 16rem; transition: margin-left .2s ease; }
        body.collapsed #sidebar { transform: translateX(-100%); }
        body.collapsed #main { margin-left: 0; }
        #overlay { display: none !important; }
    }
    @media print {
        #sidebar, #overlay, header, .no-print { display: none !important; }
        #main { margin-left: 0 !important; }
        body { background: #fff !important; }
        main { max-width: none !important; padding: 0 !important; }
    }
@endsection

@section('body')
    @php($user = auth()->user())

    <div id="overlay" class="fixed inset-0 z-30 bg-black/40" data-close-nav></div>

    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col text-white shadow-xl @yield('sidebar_class', 'bg-brand')">
        <div class="flex h-14 items-center justify-between px-4">
            <div class="leading-tight">
                <div class="text-lg font-bold tracking-tight">SmartMMS</div>
                <div class="text-xs text-white/70">@yield('brand_sub')</div>
            </div>
            <button type="button" class="rounded-lg p-2 text-xl hover:bg-white/10" data-menu aria-label="Close menu">&times;</button>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-2" aria-label="Main menu">
            @yield('nav')
        </nav>

        <div class="border-t border-white/10 p-3 text-sm">
            <div class="truncate font-semibold">{{ $user->name }}</div>
            <div class="truncate text-xs text-white/70">{{ $user->email }}</div>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button type="submit" class="w-full rounded-lg bg-white/10 px-3 py-3 text-base font-semibold hover:bg-white/20">Log out</button>
            </form>
        </div>
    </aside>

    <div id="main" class="min-h-screen">
        <header class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-slate-200 bg-white px-4 shadow-sm">
            <button type="button" class="rounded-lg p-2 text-2xl leading-none text-brand hover:bg-slate-100" data-menu aria-label="Open or close menu">&#9776;</button>
            <div class="min-w-0 flex-1">
                <div class="truncate text-base font-bold text-brand">@yield('title')</div>
                @hasSection('header_sub')
                    <div class="truncate text-xs text-slate-500">@yield('header_sub')</div>
                @endif
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-5 md:px-6">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var body = document.body;
            var wide = window.matchMedia('(min-width: 768px)');

            try {
                if (wide.matches && localStorage.getItem('smartmms.sidebar') === 'collapsed') {
                    body.classList.add('collapsed');
                }
            } catch (e) {}

            function toggle() {
                if (wide.matches) {
                    body.classList.toggle('collapsed');
                    try {
                        localStorage.setItem('smartmms.sidebar', body.classList.contains('collapsed') ? 'collapsed' : 'open');
                    } catch (e) {}
                } else {
                    body.classList.toggle('nav-open');
                }
            }

            document.querySelectorAll('[data-menu]').forEach(function (button) {
                button.addEventListener('click', toggle);
            });
            document.querySelectorAll('[data-close-nav]').forEach(function (el) {
                el.addEventListener('click', function () { body.classList.remove('nav-open'); });
            });

            // Copy buttons: <button data-copy="#elementId"> copies that element's text.
            document.querySelectorAll('[data-copy]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var source = document.querySelector(button.getAttribute('data-copy'));
                    if (!source) { return; }
                    var text = 'value' in source ? source.value : source.textContent.trim();
                    var done = function () {
                        var old = button.textContent;
                        button.textContent = 'Copied!';
                        setTimeout(function () { button.textContent = old; }, 1800);
                    };
                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(text).then(done);
                        return;
                    }
                    var helper = document.createElement('textarea');
                    helper.value = text;
                    document.body.appendChild(helper);
                    helper.select();
                    try { document.execCommand('copy'); done(); } catch (e) {}
                    document.body.removeChild(helper);
                });
            });
        })();
    </script>
@endpush
