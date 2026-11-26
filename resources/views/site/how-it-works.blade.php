@extends('layouts.public')

@section('title', 'How it works')
@section('description', 'From your first request to the first dose: how SmartMMS works step by step, with the box buttons and lights explained.')

@section('content')
    <section class="bg-gradient-to-b from-sky-50 to-white">
        <div class="mx-auto max-w-4xl px-4 py-12 text-center">
            <h1 class="text-4xl font-extrabold tracking-tight text-brand">How SmartMMS works</h1>
            <p class="mt-3 text-xl text-slate-600">Six easy steps, from your first request to the first dose taken.</p>
        </div>
    </section>

    <section class="mx-auto max-w-4xl px-4">
        <ol class="space-y-5">
            @foreach ([
                ['Ask for an account', 'Fill in the short request form. It only takes a minute. You do not need to create a password yet.', '📝'],
                ['We set everything up', 'Our team calls you, opens your family account and prepares one box for each family member. You receive the boxes and a printed setup sheet for each one. Or we help you over the phone.', '🤝'],
                ['We set up the Wi-Fi for you', 'Tell us your home Wi-Fi name and password. We type them into your account and your boxes connect by themselves. You do not need to set anything up on the box.', '📶'],
                ['Plug in at home', 'Power on the box at home. It shows as Online on your dashboard within a minute or two. If your Wi-Fi password changes, call us and we update it. Only our team can see it.', '🔌'],
                ['Add medicines from your phone', 'Log in, press "+ Add medicine", choose the person, the medicine, the compartment, the times and the days. The wizard shows a summary like "Rahim\'s box will beep at 08:00 and 20:00 and light compartment 2." The box picks up the change by itself.', '💊'],
                ['The box beeps and lights the compartment', 'At dose time the person\'s own box beeps and the LED of the compartment with that medicine lights up. If two medicines are due together, both compartments light up.', '💡'],
                ['Press Confirm, the family sees it', 'The person takes the medicine and presses Confirm on the box. Your dashboard shows it as taken. If nobody confirms, you see "Missed" and an alert, so you can call them.', '✅'],
            ] as $i => [$title, $text, $icon])
                <li class="flex gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-brand text-xl font-bold text-white">{{ $i + 1 }}</div>
                    <div>
                        <h2 class="text-xl font-bold text-brand">{{ $icon }} {{ $title }}</h2>
                        <p class="mt-1 text-lg text-slate-700">{{ $text }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="mx-auto mt-12 grid max-w-4xl gap-6 px-4 md:grid-cols-2">
        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-xl font-bold text-brand">The two buttons on the box</h2>
            <dl class="mt-3 space-y-3 text-lg">
                <div><dt class="font-bold">Confirm</dt><dd class="text-slate-700">"I took my medicine." Confirms every compartment that is lit.</dd></div>
                <div><dt class="font-bold">Snooze</dt><dd class="text-slate-700">"Remind me again in a few minutes."</dd></div>
                <div><dt class="font-bold">Hold both for 15 seconds</dt><dd class="text-slate-700">Factory reset. The box forgets its Wi-Fi and settings. Ask us first.</dd></div>
            </dl>
        </div>

        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-xl font-bold text-brand">What the lights mean</h2>
            <ul class="mt-3 space-y-3 text-lg">
                <li class="flex items-center gap-3"><span class="h-4 w-4 rounded-full bg-slate-800"></span><span>A compartment LED is on: <strong>take the medicine in that compartment</strong>.</span></li>
                <li class="flex items-center gap-3"><span class="h-4 w-4 rounded-full bg-yellow-400"></span><span>Yellow steady: a normal reminder.</span></li>
                <li class="flex items-center gap-3"><span class="h-4 w-4 animate-pulse rounded-full bg-yellow-400"></span><span>Yellow blinking fast: insulin.</span></li>
                <li class="flex items-center gap-3"><span class="h-4 w-4 rounded-full bg-green-500"></span><span>Green: confirmed, well done.</span></li>
                <li class="flex items-center gap-3"><span class="h-4 w-4 rounded-full bg-red-500"></span><span>Red: the dose was missed.</span></li>
                <li class="flex items-center gap-3"><span class="h-4 w-4 animate-pulse rounded-full bg-red-500"></span><span>Red double blink: the storage temperature is out of range.</span></li>
            </ul>
        </div>
    </section>

    <section class="mx-auto mt-12 max-w-4xl px-4">
        <div class="rounded-2xl border-2 border-amber-300 bg-amber-50 p-6">
            <h2 class="text-xl font-bold text-amber-900">What SmartMMS does not do</h2>
            <p class="mt-1 text-lg text-amber-900">
                SmartMMS is a reminder and logging tool. It does not calculate or recommend insulin doses, it does not diagnose, and it is not a medical device.
                You enter the doses your doctor prescribed, and SmartMMS reminds you.
            </p>
        </div>
    </section>

    @include('site.partials.cta')
@endsection
