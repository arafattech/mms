{{-- Sidebar link. Only shown when the route exists, so menu items appear as pages are built. Optional $badge shows a count. --}}
@if (Route::has($route))
    <a href="{{ route($route) }}"
       class="flex items-center gap-3 rounded-xl px-3 py-3 text-base font-medium {{ request()->routeIs($match ?? $route) ? 'bg-white/20' : 'hover:bg-white/10' }}"
       @if (request()->routeIs($match ?? $route)) aria-current="page" @endif>
        <span class="w-6 text-center text-xl" aria-hidden="true">{{ $icon }}</span>
        <span class="flex-1">{{ $label }}</span>
        @if (! empty($badge))
            <span class="rounded-full bg-amber-400 px-2 py-0.5 text-xs font-bold text-slate-900">{{ $badge }}</span>
        @endif
    </a>
@endif
