<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Welcome') - {{ config('app.name') }}</title>
    @hasSection('description')
        <meta name="description" content="@yield('description')">
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            DEFAULT: '#003366',
                            light: '#006699',
                        },
                    },
                },
            },
        };
    </script>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; }
        /* One look for every dropdown: a visible arrow so people see it can be opened. */
        select, .dropdown-arrow {
            appearance: none; -webkit-appearance: none;
            background-color: #fff;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%23003366' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 7.5l5 5 5-5'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.9rem center;
            background-size: 1.25rem;
            padding-right: 2.75rem !important;
            cursor: pointer;
        }
        select:disabled { cursor: not-allowed; opacity: .6; }
        @yield('styles')
    </style>
    @stack('head')
</head>
<body class="bg-slate-100 text-slate-800 antialiased">
@yield('body')
@stack('scripts')
</body>
</html>
