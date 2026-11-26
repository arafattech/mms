@push('scripts')
    <script>
        (function () {
            'use strict';

            var DAY_NAMES = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
            var TIME_PATTERN = /^([01]\d|2[0-3]):[0-5]\d$/;
            var CHIP_CLASS = 'inline-flex items-center gap-2 rounded-full bg-brand px-4 py-2 text-lg font-bold text-white';
            var REMOVE_CLASS = 'text-xl leading-none text-white/80 hover:text-white';

            function one(selector, root) { return (root || document).querySelector(selector); }
            function many(selector, root) { return Array.prototype.slice.call((root || document).querySelectorAll(selector)); }

            // ---- "Every day" box and the seven day boxes stay in step ----------------------------
            many('[data-days]').forEach(function (box) {
                var all = one('[data-days-all]', box);
                var days = many('input[name="days[]"]', box);

                function sync() {
                    all.checked = days.every(function (day) { return day.checked; });
                }

                all.addEventListener('change', function () {
                    days.forEach(function (day) { day.checked = all.checked; });
                });
                days.forEach(function (day) { day.addEventListener('change', sync); });
                sync();
            });

            // ---- Time chips: quick buttons, a time box and a chip for each chosen time -----------
            many('[data-time-chips]').forEach(function (box) {
                var list = one('[data-time-list]', box);
                var input = one('[data-time-input]', box);
                var empty = one('[data-time-empty]', box);

                function chosen() {
                    return many('input[name="times[]"]', list).map(function (field) { return field.value; });
                }

                function refresh() {
                    if (empty) { empty.classList.toggle('hidden', chosen().length > 0); }
                }

                function sortChips() {
                    many('[data-chip]', list)
                        .sort(function (a, b) { return a.getAttribute('data-chip') < b.getAttribute('data-chip') ? -1 : 1; })
                        .forEach(function (chip) { list.insertBefore(chip, empty); });
                }

                function add(value) {
                    if (!TIME_PATTERN.test(value)) { return false; }
                    if (chosen().indexOf(value) !== -1) { return true; }

                    var chip = document.createElement('span');
                    chip.className = CHIP_CLASS;
                    chip.setAttribute('data-chip', value);

                    var label = document.createElement('span');
                    label.textContent = value;

                    var remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = REMOVE_CLASS;
                    remove.setAttribute('data-time-remove', '');
                    remove.setAttribute('aria-label', 'Remove ' + value);
                    remove.textContent = '×';

                    var hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'times[]';
                    hidden.value = value;

                    chip.appendChild(label);
                    chip.appendChild(remove);
                    chip.appendChild(hidden);
                    list.insertBefore(chip, empty);

                    sortChips();
                    refresh();
                    return true;
                }

                box.addEventListener('click', function (event) {
                    var preset = event.target.closest('[data-time-preset]');
                    if (preset) { add(preset.getAttribute('data-time-preset')); return; }

                    if (event.target.closest('[data-time-add]')) { add(input.value); return; }

                    var remove = event.target.closest('[data-time-remove]');
                    if (remove) {
                        var chip = remove.closest('[data-chip]');
                        if (chip) { chip.remove(); refresh(); }
                    }
                });

                // Enter in the time box adds the time instead of sending the form.
                input.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter') { event.preventDefault(); add(input.value); }
                });

                refresh();
            });

            // ---- The add-medicine wizard ----------------------------------------------------------
            var form = one('[data-wizard]');
            if (!form) { return; }

            var radios = function (name) { return many('input[name="' + name + '"]', form); };
            var checked = function (name) { return one('input[name="' + name + '"]:checked', form); };

            // Show the compartment picture of the chosen member and hide the others.
            function activateGrid() {
                var member = checked('member_id');
                var id = member ? member.value : null;

                many('[data-grid-for]', form).forEach(function (grid) {
                    var active = grid.getAttribute('data-grid-for') === id;
                    grid.classList.toggle('hidden', !active);
                    many('input', grid).forEach(function (field) {
                        if (!active) { field.checked = false; }
                        // hidden grids must not send their compartment
                        field.disabled = !active || field.hasAttribute('data-taken');
                    });
                });

                var placeholder = one('[data-grid-placeholder]', form);
                if (placeholder) { placeholder.classList.toggle('hidden', id !== null); }
            }

            // Tablet fields or insulin fields, depending on the kind.
            function applyKind() {
                var kind = checked('kind');
                var insulin = kind && kind.value === 'insulin';
                many('[data-insulin-only]', form).forEach(function (el) { el.classList.toggle('hidden', !insulin); });
                many('[data-oral-only]', form).forEach(function (el) { el.classList.toggle('hidden', insulin); });
            }

            radios('member_id').forEach(function (r) { r.addEventListener('change', activateGrid); });
            radios('kind').forEach(function (r) { r.addEventListener('change', applyKind); });
            applyKind();

            // When the page came back with errors the server shows every step at once. Nothing more to do.
            if (form.hasAttribute('data-wizard-off')) { return; }

            var panels = many('[data-step]', form);
            var dots = many('[data-step-dot]', form);
            var current = 0;

            function value(name) {
                var field = one('[name="' + name + '"]', form);
                return field ? field.value.trim() : '';
            }

            function chosenTimes() {
                return many('input[name="times[]"]', form).map(function (f) { return f.value; }).sort();
            }

            function chosenDays() {
                return many('input[name="days[]"]:checked', form).map(function (f) { return parseInt(f.value, 10); });
            }

            function chosenSlot() {
                var grid = one('[data-grid-for]:not(.hidden)', form);
                if (!grid) { return { has: false, picked: false, number: null }; }
                var anyChoice = many('input[type="radio"]', grid).length > 0;
                var pick = one('input[type="radio"]:checked', grid);
                return {
                    has: anyChoice,
                    picked: !!pick,
                    number: pick && pick.value !== '' ? pick.value : null
                };
            }

            // Returns an error text, or '' when the step is fine.
            function check(step) {
                var kind = checked('kind');
                var insulin = kind && kind.value === 'insulin';

                if (step === 1 && !checked('member_id')) { return 'Please choose who this medicine is for.'; }
                if (step === 2) {
                    if (value('name') === '') { return 'Please type the name of the medicine.'; }
                    if (!kind) { return 'Please choose if this is insulin or not.'; }
                    if (insulin && value('insulin_type') === '') { return 'Please choose the type of insulin.'; }
                }
                if (step === 3) {
                    var slot = chosenSlot();
                    if (slot.has && !slot.picked) { return 'Please choose a compartment, or "No compartment".'; }
                }
                if (step === 4 && chosenTimes().length === 0) { return 'Please add at least one time.'; }
                if (step === 5) {
                    if (chosenDays().length === 0) { return 'Please choose at least one day.'; }
                    if (insulin) {
                        var units = parseFloat(value('insulin_units'));
                        if (!(units >= 0.5)) { return 'Please type the number of insulin units your doctor prescribed.'; }
                    } else if (value('dose_text') === '') {
                        return 'Please say how much to take, for example "1 tablet".';
                    }
                    var start = value('start_date');
                    var end = value('end_date');
                    if (start && end && end < start) { return 'The end date cannot be before the start date.'; }
                }
                return '';
            }

            // The same sentence the server shows after saving.
            function sentence() {
                var member = checked('member_id');
                var name = member ? member.getAttribute('data-name') : '';
                var hasBox = member && member.getAttribute('data-has-box') === '1';
                var times = chosenTimes();
                var when = times.length > 1
                    ? times.slice(0, -1).join(', ') + ' and ' + times[times.length - 1]
                    : (times[0] || '');
                var days = chosenDays();

                if (days.length > 0 && days.length < 7) {
                    when += ' (' + days.map(function (d) { return DAY_NAMES[d]; }).join(', ') + ')';
                }
                if (!hasBox) { return name + ' has no box yet. Once a box is given it will beep at ' + when + '.'; }

                var slot = chosenSlot().number;
                return name + "'s box will beep at " + when + (slot ? ' and light compartment ' + slot + '.' : '.');
            }

            function describe() {
                var kind = checked('kind');
                var insulin = kind && kind.value === 'insulin';
                var days = chosenDays();
                var lines = [];

                var title = value('name') + (value('strength') ? ' ' + value('strength') : '');
                lines.push(['Medicine', title + (insulin ? ' (insulin' + (value('insulin_type') ? ', ' + value('insulin_type') : '') + ')' : '')]);

                if (insulin) {
                    lines.push(['Dose', value('insulin_units') + ' units']);
                } else {
                    lines.push(['Dose', value('dose_text')]);
                }
                var meal = one('[name="meal_relation"]', form);
                if (meal && meal.value !== 'any') { lines.push(['Meal', meal.options[meal.selectedIndex].text]); }
                lines.push(['Times', chosenTimes().join(', ')]);
                lines.push(['Days', days.length === 7 ? 'Every day' : days.map(function (d) { return DAY_NAMES[d]; }).join(', ')]);
                if (value('start_date')) { lines.push(['Starts', value('start_date')]); }
                if (value('end_date')) { lines.push(['Ends', value('end_date')]); }

                return lines;
            }

            function buildSummary() {
                var text = one('[data-summary-text]', form);
                var list = one('[data-summary-list]', form);
                if (text) { text.textContent = sentence(); }
                if (!list) { return; }

                while (list.firstChild) { list.removeChild(list.firstChild); }
                describe().forEach(function (line) {
                    var row = document.createElement('div');
                    row.className = 'flex justify-between gap-4 border-b border-slate-100 py-2 last:border-0';
                    var term = document.createElement('dt');
                    term.className = 'text-slate-500';
                    term.textContent = line[0];
                    var detail = document.createElement('dd');
                    detail.className = 'text-right font-semibold';
                    detail.textContent = line[1];
                    row.appendChild(term);
                    row.appendChild(detail);
                    list.appendChild(row);
                });
            }

            function show(index) {
                current = index;
                panels.forEach(function (panel, i) { panel.classList.toggle('hidden', i !== index); });
                dots.forEach(function (dot, i) {
                    dot.classList.toggle('bg-brand', i <= index);
                    dot.classList.toggle('text-white', i <= index);
                    dot.classList.toggle('bg-slate-200', i > index);
                    dot.classList.toggle('text-slate-500', i > index);
                });
                if (index === panels.length - 1) { buildSummary(); }
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }

            form.addEventListener('click', function (event) {
                var next = event.target.closest('[data-step-next]');
                var back = event.target.closest('[data-step-back]');

                if (next) {
                    var error = check(current + 1);
                    var box = one('[data-step-error]', panels[current]);
                    if (box) { box.textContent = error; box.classList.toggle('hidden', error === ''); }
                    if (error === '') { show(Math.min(current + 1, panels.length - 1)); }
                } else if (back) {
                    show(Math.max(current - 1, 0));
                }
            });

            // Enter inside a text box should go to the next step, not send the form half finished.
            form.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' && event.target.tagName === 'INPUT' && current < panels.length - 1) {
                    event.preventDefault();
                    var next = one('[data-step-next]', panels[current]);
                    if (next) { next.click(); }
                }
            });

            activateGrid();
            show(0);
        })();
    </script>
@endpush
