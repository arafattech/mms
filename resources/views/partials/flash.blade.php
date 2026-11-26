@if (session('success'))
    <div class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-base font-medium text-green-800" role="status">
        {{ session('success') }}
    </div>
@endif

@if (session('status'))
    <div class="mb-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-base font-medium text-sky-800" role="status">
        {{ session('status') }}
    </div>
@endif

@if (session('warning'))
    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base font-medium text-amber-800" role="alert">
        {{ session('warning') }}
    </div>
@endif

@if (session('error'))
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-base font-medium text-red-800" role="alert">
        {{ session('error') }}
    </div>
@endif
