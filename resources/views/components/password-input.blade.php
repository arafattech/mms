@props([
    'name',
    'autocomplete' => 'current-password',
])

{{-- Password box with a Show / Hide button, so people can check what they typed. --}}
<div class="relative">
    <input id="{{ $name }}" name="{{ $name }}" type="password" required autocomplete="{{ $autocomplete }}"
           {{ $attributes->merge(['class' => 'w-full rounded-xl border border-slate-300 px-4 py-3 pr-20 text-lg focus:outline-none focus:ring-2']) }}>
    <button type="button"
            class="absolute inset-y-0 right-0 my-1 mr-1 rounded-lg px-3 text-sm font-semibold text-slate-600 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-400"
            aria-label="Show password" aria-pressed="false"
            onclick="var i=document.getElementById('{{ $name }}'),s=i.type==='password';i.type=s?'text':'password';this.textContent=s?'Hide':'Show';this.setAttribute('aria-pressed',s);this.setAttribute('aria-label',s?'Hide password':'Show password');">Show</button>
</div>
