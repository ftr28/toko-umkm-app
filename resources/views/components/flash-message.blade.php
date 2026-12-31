@if (session('warning'))
    <div class="rounded-lg bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800 flex items-start gap-2" role="alert">
        <span class="font-semibold shrink-0">Peringatan:</span>
        <span>{{ session('warning') }}</span>
    </div>
@endif

@if (session('info'))
    <div class="rounded-lg bg-sky-50 border border-sky-200 px-4 py-3 text-sm text-sky-800 flex items-start gap-2" role="status">
        <span class="font-semibold shrink-0">Info:</span>
        <span>{{ session('info') }}</span>
    </div>
@endif
