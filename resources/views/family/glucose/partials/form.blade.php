{{-- Glucose reading fields. $reading is null when adding. --}}
<div class="grid gap-4 sm:grid-cols-2">
    <x-field label="Glucose (mg/dL)" name="value_mgdl" type="number" :value="$reading?->value_mgdl" required min="20" max="600" inputmode="numeric" autocomplete="off"
             placeholder="for example 126" />
    <x-field label="When was it measured?" name="context" as="select" :value="$reading?->context ?? 'random'" :options="$contexts" required />
</div>

<div class="mt-4 grid gap-4 sm:grid-cols-2">
    <x-field label="Date and time" name="measured_at" type="datetime-local" :value="$measuredAt" required />
    <x-field label="Note (optional)" name="note" :value="$reading?->note" placeholder="for example after a walk" autocomplete="off" />
</div>
