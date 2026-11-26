@extends('layouts.public')

@section('title', 'Questions and answers')
@section('description', 'Answers to common questions: cost, Wi-Fi, power cuts, offline boxes, privacy and more.')

@section('content')
    <section class="bg-gradient-to-b from-sky-50 to-white">
        <div class="mx-auto max-w-4xl px-4 py-12 text-center">
            <h1 class="text-4xl font-extrabold tracking-tight text-brand">Questions and answers</h1>
            <p class="mt-3 text-xl text-slate-600">Tap a question to read the answer.</p>
        </div>
    </section>

    <section class="mx-auto max-w-3xl space-y-3 px-4">
        @foreach ([
            ['Who sets up my account?', 'We do. You send a request, our team calls you and opens your family account. You choose your own password the first time you log in.'],
            ['How much does it cost?', 'The price depends on how many boxes your family needs. Send a request or call us ('.config('smartmms.support_phone').') and we will tell you before anything starts.'],
            ['Do I need a computer?', 'No. A phone is enough to use the website. We set up the box and its Wi-Fi for you.'],
            ['Does every family member need a box?', 'Each person who takes medicine gets their own box, so the right box beeps for the right person. One family account manages all the boxes.'],
            ['What if the Wi-Fi at home stops working?', 'The box cannot talk to the website while the Wi-Fi is down, so your dashboard shows it as offline. When the Wi-Fi is back the box sends what it recorded. A dose that nobody confirmed shows as missed.'],
            ['What happens in a power cut?', 'The box needs power to run. While it is off it cannot remind anyone, and doses that came and went show as missed. When the power returns the box starts again and shows as online after a minute or two.'],
            ['My dashboard says a box is offline. What should I do?', 'Check that the box has power and that the home Wi-Fi works. Wait a couple of minutes. If it stays offline, call us and tell us the serial number.'],
            ['The time on the box looks wrong.', 'The box sets its clock from the internet. Check the Wi-Fi. If it is still wrong after a few minutes, call us.'],
            ['I lost the setup sheet or the device token.', 'The token cannot be shown again for safety. Call us and we make a new token and print a new sheet. The old token stops working.'],
            ['Can my brother or sister also use the website?', 'Yes. The family owner can create extra logins for relatives. They can add medicines and see the history, but cannot create logins or delete members.'],
            ['Who can see our medicines?', 'Only your family. Our company staff can see whether a box is online and how many doses were taken, but never which medicines or glucose readings.'],
            ['Can SmartMMS tell me how much insulin to take?', 'No. SmartMMS is a reminder and logging tool. It never calculates or recommends doses and it is not a medical device. Always follow your doctor\'s prescription.'],
            ['Can I stop using SmartMMS?', 'Yes, at any time. Call us and we switch the account off.'],
        ] as [$question, $answer])
            <details class="group rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 open:ring-brand-light">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 text-lg font-bold text-brand">
                    <span>{{ $question }}</span>
                    <span class="text-2xl leading-none transition group-open:rotate-45" aria-hidden="true">+</span>
                </summary>
                <p class="mt-3 text-lg text-slate-700">{{ $answer }}</p>
            </details>
        @endforeach
    </section>

    <section class="mx-auto mt-10 max-w-3xl px-4">
        <div class="rounded-2xl bg-sky-50 p-6 text-center ring-1 ring-sky-200">
            <p class="text-lg text-slate-700">Did not find your answer? <a href="{{ route('site.support') }}" class="font-bold text-brand-light hover:underline">Talk to our support team</a>.</p>
        </div>
    </section>

    @include('site.partials.cta')
@endsection
