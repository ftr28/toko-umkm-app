@props([
    'href',
    'title',
    'description' => null,
    'icon' => null,
])

<a href="{{ $href }}"
    class="group flex items-start gap-3 bg-white rounded-xl border border-gray-200 p-4 shadow-sm hover:border-emerald-300 hover:bg-emerald-50/40 transition-colors">
    @if ($icon)
        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 group-hover:bg-emerald-600 group-hover:text-white transition-colors">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" />
            </svg>
        </span>
    @endif
    <div class="min-w-0">
        <p class="text-sm font-semibold text-gray-900 group-hover:text-emerald-700">{{ $title }}</p>
        @if ($description)
            <p class="text-xs text-gray-500 mt-0.5">{{ $description }}</p>
        @endif
    </div>
</a>
