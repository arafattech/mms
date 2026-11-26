@extends('layouts.admin')

@section('title', 'Device setup sheet')
@section('header_sub', $device->serial)

@section('content')
    @if ($addressWarning = \App\Support\WebsiteAddress::warning())
        <div class="no-print mb-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-base text-amber-900">
            <strong>Check before you give this box to a family:</strong> {{ $addressWarning }}
        </div>
    @endif

    <div class="no-print mb-4 flex flex-wrap items-center gap-3">
        <x-btn type="button" onclick="window.print()">🖨 Print this sheet</x-btn>
        <x-btn :href="route('admin.devices.show', $device)" variant="ghost">Back to box</x-btn>
        @if ($token)
            <span class="text-sm font-medium text-amber-800">The token is shown on this page only now. Print before you leave or reload.</span>
        @endif
    </div>

    <div class="no-print mx-auto mb-4 max-w-3xl rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-base text-sky-900">
        <strong>Before you send this box (for you, not printed):</strong>
        <ol class="mt-1 list-decimal space-y-1 pl-6">
            <li>Give the box its <strong>Website address</strong> and <strong>Device token</strong> (below) and let it connect once on your own Wi-Fi.</li>
            <li>
                @if ($device->family?->hasWifi())
                    The home Wi-Fi <strong>{{ $device->family->wifi_ssid }}</strong> is saved for this family. The box receives it at its next check-in.
                @elseif ($device->family)
                    <a href="{{ route('admin.families.show', $device->family) }}" class="font-semibold underline">Type the family's home Wi-Fi name and password</a>. The box receives it at its next check-in.
                @else
                    Assign the box to a family first, then type that family's home Wi-Fi on the family page.
                @endif
            </li>
            <li>Wait until the box shows <em>Online</em> after it has the home Wi-Fi, then send it.</li>
        </ol>
    </div>

    <article class="mx-auto max-w-3xl rounded-2xl border-2 border-brand bg-white p-8 text-slate-900 shadow-sm print:shadow-none">
        <header class="flex items-start justify-between gap-4 border-b-2 border-brand pb-4">
            <div>
                <div class="text-3xl font-extrabold tracking-tight text-brand">{{ config('smartmms.company_name') }}</div>
                <div class="text-lg font-semibold">Device setup sheet</div>
            </div>
            <div class="text-right text-sm text-slate-600">{{ \App\Support\Display::date(now()) }}</div>
        </header>

        <dl class="mt-5 grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-sm font-medium text-slate-500">Family</dt>
                <dd class="text-xl font-bold">{{ $device->family?->name ?? 'Not assigned yet' }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500">Box serial number</dt>
                <dd class="font-mono text-xl font-bold">{{ $device->serial }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500">Compartments</dt>
                <dd class="text-xl font-bold">{{ $device->slot_count }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500">Website address</dt>
                <dd class="break-all font-mono text-xl font-bold">{{ $websiteAddress }}</dd>
            </div>
        </dl>

        <div class="mt-5 rounded-xl border-2 border-dashed border-slate-400 p-4">
            <div class="text-sm font-medium text-slate-500">Device token (like a password for this box)</div>
            @if ($token)
                <div class="mt-1 break-all font-mono text-2xl font-extrabold tracking-wider">{{ $token }}</div>
            @else
                <div class="mt-1 text-base font-semibold text-red-700">
                    The token cannot be shown again. Open the box page and press "Make new token", then print a new sheet.
                </div>
            @endif
        </div>

        <h2 class="mt-6 text-lg font-bold text-brand">Start your box in 2 steps</h2>
        <ol class="mt-3 space-y-3 text-lg">
            <li class="flex gap-3"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand font-bold text-white">1</span><span><strong>Power on</strong> the box at home with its USB cable. We already set up your home Wi-Fi in the box.</span></li>
            <li class="flex gap-3"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand font-bold text-white">2</span><span>Wait one or two minutes. The box shows <em>Online</em> on the website. If it does not, check that your home Wi-Fi works, then call us.</span></li>
        </ol>

        <footer class="mt-6 border-t pt-4 text-sm text-slate-600">
            <p><strong>Keep this sheet safe.</strong> Anyone who has the token can connect a box to your account.</p>
            <p class="mt-1">
                Need help? Call {{ config('smartmms.support_phone') }} · WhatsApp {{ config('smartmms.support_whatsapp') }} ·
                {{ config('smartmms.support_email') }} · {{ config('smartmms.support_hours') }}
            </p>
        </footer>
    </article>
@endsection
