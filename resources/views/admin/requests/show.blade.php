@extends('layouts.admin')

@section('title', $registrationRequest->family_name)
@section('header_sub', 'Account request')

@section('content')
    @php
        $r = $registrationRequest;
    @endphp

    <div class="mx-auto max-w-3xl space-y-6">
        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-bold text-brand">Request details</h2>
                @if ($r->status === 'pending')
                    <x-chip tone="amber">Waiting</x-chip>
                @elseif ($r->status === 'approved')
                    <x-chip tone="green">Approved</x-chip>
                @else
                    <x-chip tone="red">Rejected</x-chip>
                @endif
            </div>

            <dl class="mt-3 grid gap-x-4 gap-y-3 text-base sm:grid-cols-2">
                <div><dt class="text-sm text-slate-500">Family name</dt><dd class="font-semibold">{{ $r->family_name }}</dd></div>
                <div><dt class="text-sm text-slate-500">Contact person</dt><dd>{{ $r->contact_name }}</dd></div>
                <div><dt class="text-sm text-slate-500">Email</dt><dd class="break-all">{{ $r->email }}</dd></div>
                <div><dt class="text-sm text-slate-500">Phone</dt><dd>{{ $r->phone }}</dd></div>
                <div><dt class="text-sm text-slate-500">Address</dt><dd>{{ $r->address ?: '-' }}</dd></div>
                <div><dt class="text-sm text-slate-500">People who need a box</dt><dd>{{ $r->member_count ?: '-' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-sm text-slate-500">Message</dt><dd class="whitespace-pre-line">{{ $r->message ?: '-' }}</dd></div>
                <div><dt class="text-sm text-slate-500">Sent</dt><dd>{{ \App\Support\Display::dateTime($r->created_at) }}</dd></div>
            </dl>
        </section>

        @if ($r->status === 'pending')
            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <h2 class="text-lg font-bold text-brand">Approve</h2>
                <p class="mt-1 text-base text-slate-600">Creates the family and the owner login. You will see a temporary password once, to give to the customer.</p>
                <x-btn :href="route('admin.requests.approve.form', $r)" variant="success" class="mt-3">Approve and create account</x-btn>
            </section>

            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <h2 class="text-lg font-bold text-red-800">Reject</h2>
                <form method="POST" action="{{ route('admin.requests.reject', $r) }}" class="mt-3 space-y-3" novalidate>
                    @csrf
                    <x-field label="Reason" name="reject_reason" as="textarea" required
                             hint="Short and polite. You can send this to the customer by phone or WhatsApp." />
                    <x-btn type="submit" variant="danger">Reject request</x-btn>
                </form>
            </section>
        @elseif ($r->status === 'approved')
            <section class="rounded-2xl bg-green-50 p-5 ring-1 ring-green-200">
                <p class="text-base text-green-900">
                    Approved on {{ \App\Support\Display::dateTime($r->reviewed_at) }} by {{ $r->reviewer?->name ?? 'the company' }}.
                    @if ($r->family)
                        <a href="{{ route('admin.families.show', $r->family) }}" class="font-semibold underline">Open the family</a>.
                    @endif
                </p>
            </section>
        @else
            @php
                $customerMessage = "Hello {$r->contact_name},\nThank you for your interest in SmartMMS. "
                    ."We are sorry, we could not open an account for {$r->family_name} right now.\n"
                    ."Reason: {$r->reject_reason}\n"
                    .'If you have questions please call us on '.config('smartmms.support_phone').'.';
            @endphp
            <section class="rounded-2xl bg-red-50 p-5 ring-1 ring-red-200">
                <p class="text-base text-red-900">
                    Rejected on {{ \App\Support\Display::dateTime($r->reviewed_at) }} by {{ $r->reviewer?->name ?? 'the company' }}.
                </p>
                <p class="mt-2 text-base text-red-900"><strong>Reason:</strong> {{ $r->reject_reason }}</p>

                <label for="customerMessage" class="mt-4 block text-sm font-medium text-red-800">Message you can send to the customer</label>
                <textarea id="customerMessage" readonly rows="6" class="mt-1 w-full rounded-xl border border-red-200 bg-white p-3 text-sm">{{ $customerMessage }}</textarea>
                <x-btn variant="ghost" size="sm" class="mt-2" data-copy="#customerMessage">Copy message</x-btn>
            </section>
        @endif

        <div><x-btn :href="route('admin.requests.index', ['status' => $r->status])" variant="ghost">Back to list</x-btn></div>
    </div>
@endsection
