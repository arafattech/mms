@php
    $isDiabetic = (bool) old('diabetic', $member->isDiabetic());
    $selectedColor = strtolower((string) old('color', $member->color ?: \App\Support\MemberColors::DEFAULT));
    $selectedBox = old('device_id', $currentBoxId);
    $boxOptions = $boxes->mapWithKeys(fn ($box) => [$box->id => $box->serial.' ('.$box->slot_count.' compartments)'])->all();
@endphp

<div class="space-y-6">
    <section class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
        <h2 class="text-lg font-bold text-brand">About this person</h2>

        <x-field label="Name" name="name" :value="$member->name" required autocomplete="off" />

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="relation" class="mb-1 block text-base font-semibold">Relation</label>
                <div class="relative" data-combo>
                    <input id="relation" name="relation" type="text" value="{{ old('relation', $member->relation) }}" autocomplete="off"
                           placeholder="Choose or type, e.g. mother" role="combobox" aria-expanded="false" aria-controls="relation-list" data-combo-input
                           class="dropdown-arrow w-full rounded-xl border bg-white px-4 py-3 text-lg focus:border-brand-light focus:outline-none focus:ring-2 focus:ring-brand-light/30 {{ $errors->has('relation') ? 'border-red-500' : 'border-slate-300' }}">
                    <ul id="relation-list" role="listbox" hidden
                        class="absolute z-20 mt-1 max-h-60 w-full overflow-auto rounded-xl border border-slate-300 bg-white py-1 shadow-lg">
                        @foreach (['mother', 'father', 'son', 'daughter', 'grandmother', 'grandfather', 'brother', 'sister', 'husband', 'wife', 'other'] as $relation)
                            <li role="option" tabindex="-1" data-value="{{ $relation }}"
                                class="cursor-pointer px-4 py-3 text-lg capitalize hover:bg-slate-100 focus:bg-slate-100 focus:outline-none">{{ $relation }}</li>
                        @endforeach
                    </ul>
                </div>
                @error('relation')<p class="mt-1 text-base font-medium text-red-700">{{ $message }}</p>@enderror
            </div>

            <x-field label="Age" name="age" type="number" :value="$member->age" min="0" max="120" inputmode="numeric" />
        </div>

        <fieldset>
            <legend class="mb-2 text-base font-semibold">Colour on the board</legend>
            <div class="flex flex-wrap gap-3">
                @foreach (\App\Support\MemberColors::optionsFor($member->color) as $hex => $colorName)
                    <label class="cursor-pointer" title="{{ $colorName }}">
                        <input type="radio" name="color" value="{{ $hex }}" class="peer sr-only" @checked($selectedColor === strtolower($hex))>
                        <span class="block h-11 w-11 rounded-full ring-2 ring-slate-200 ring-offset-2 transition peer-checked:ring-4 peer-checked:ring-slate-900/60 peer-focus-visible:ring-brand-light"
                              style="background-color: {{ $hex }}"></span>
                        <span class="sr-only">{{ $colorName }}</span>
                    </label>
                @endforeach
            </div>
            @error('color')<p class="mt-1 text-base font-medium text-red-700">{{ $message }}</p>@enderror
        </fieldset>

        <x-field label="Notes" name="notes" as="textarea" :value="$member->notes" hint="Optional. For example allergies or what the doctor said. Only your family sees this." />
    </section>

    <section class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
        <h2 class="text-lg font-bold text-brand">Diabetes</h2>

        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-4 hover:bg-slate-50">
            <input type="checkbox" id="diabetic" name="diabetic" value="1" class="h-6 w-6 rounded border-slate-400 text-brand focus:ring-brand-light" @checked($isDiabetic)>
            <span>
                <span class="block text-lg font-semibold">Diabetic member</span>
                <span class="block text-sm text-slate-500">Turns on glucose readings, insulin and the Diabetes pages for this person.</span>
            </span>
        </label>

        <div id="diabetesFields" class="space-y-4 {{ $isDiabetic ? '' : 'hidden' }}">
            <x-field label="Type of diabetes" name="diabetes_type" as="select" :value="$member->diabetes_type" blank="Choose..."
                     :options="['type1' => 'Type 1', 'type2' => 'Type 2', 'gestational' => 'Gestational', 'other' => 'Other']" />

            <div>
                <div class="mb-1 text-base font-semibold">Glucose target range (mg/dL)</div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field label="Low (below this is too low)" name="glucose_low" type="number" :value="$member->glucose_low ?: 70" min="40" max="120" inputmode="numeric" />
                    <x-field label="High (above this is too high)" name="glucose_high" type="number" :value="$member->glucose_high ?: 180" min="100" max="400" inputmode="numeric" />
                </div>
                <p class="mt-1 text-sm text-slate-500">Use the numbers your doctor gave you. The usual range is 70 to 180.</p>
            </div>
        </div>
    </section>

    <section class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
        <h2 class="text-lg font-bold text-brand">Medicine box</h2>

        @if ($boxOptions === [])
            <div class="rounded-xl bg-amber-50 p-4 text-base text-amber-900">
                You have no free box right now. Save this member first. When the company assigns another box to your family you can give it here.
                Need one? Call {{ config('smartmms.support_phone') }}.
            </div>
        @else
            <x-field label="Give a box to this person" name="device_id" as="select" :value="$selectedBox" blank="No box yet"
                     :options="$boxOptions" hint="Only free boxes of your family are listed. A box can belong to one person." />
        @endif
    </section>
</div>

@push('scripts')
    <script>
        (function () {
            var checkbox = document.getElementById('diabetic');
            var fields = document.getElementById('diabetesFields');
            if (!checkbox || !fields) { return; }
            checkbox.addEventListener('change', function () {
                fields.classList.toggle('hidden', !checkbox.checked);
            });
        })();
    </script>
@endpush

@push('scripts')
    <script>
        // Relation dropdown: tap the box to see the list, tap a choice to fill it. Typing something else still works.
        document.querySelectorAll('[data-combo]').forEach(function (box) {
            var input = box.querySelector('[data-combo-input]');
            var list = box.querySelector('[role=listbox]');
            var items = Array.prototype.slice.call(list.querySelectorAll('[role=option]'));

            function open() { list.hidden = false; input.setAttribute('aria-expanded', 'true'); }
            function close() { list.hidden = true; input.setAttribute('aria-expanded', 'false'); }
            function pick(item) { input.value = item.getAttribute('data-value'); close(); input.focus(); }

            input.addEventListener('focus', open);
            input.addEventListener('click', open);
            input.addEventListener('input', function () {
                var typed = input.value.trim().toLowerCase();
                items.forEach(function (item) { item.hidden = typed !== '' && item.getAttribute('data-value').indexOf(typed) === -1; });
                open();
            });
            input.addEventListener('keydown', function (e) {
                var visible = items.filter(function (item) { return !item.hidden; });
                if (e.key === 'ArrowDown' && visible.length) { e.preventDefault(); open(); visible[0].focus(); }
                if (e.key === 'Escape') { close(); }
            });
            items.forEach(function (item, i) {
                item.addEventListener('mousedown', function (e) { e.preventDefault(); });
                item.addEventListener('click', function () { pick(item); });
                item.addEventListener('keydown', function (e) {
                    var visible = items.filter(function (x) { return !x.hidden; });
                    var at = visible.indexOf(item);
                    if (e.key === 'ArrowDown' && visible[at + 1]) { e.preventDefault(); visible[at + 1].focus(); }
                    if (e.key === 'ArrowUp') { e.preventDefault(); (visible[at - 1] || input).focus(); }
                    if (e.key === 'Enter') { e.preventDefault(); pick(item); }
                    if (e.key === 'Escape') { close(); input.focus(); }
                });
            });
            document.addEventListener('click', function (e) { if (!box.contains(e.target)) { close(); } });
        });
    </script>
@endpush
