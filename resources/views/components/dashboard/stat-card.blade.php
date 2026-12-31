@props([
    'label',
    'value',
    'subtext' => null,
    'tone' => 'emerald',
    'icon' => null,
])

@php
    $tones = [
        'emerald' => ['border' => 'border-gray-200', 'iconBg' => 'bg-emerald-50 text-emerald-600', 'value' => 'text-gray-900'],
        'amber' => ['border' => 'border-amber-200', 'iconBg' => 'bg-amber-50 text-amber-600', 'value' => 'text-amber-700'],
        'red' => ['border' => 'border-red-200', 'iconBg' => 'bg-red-50 text-red-600', 'value' => 'text-red-700'],
        'blue' => ['border' => 'border-blue-200', 'iconBg' => 'bg-blue-50 text-blue-600', 'value' => 'text-blue-700'],
    ];
    $style = $tones[$tone] ?? $tones['emerald'];
@endphp

<div class="bg-white rounded-xl border {{ $style['border'] }} shadow-sm p-5 hover:shadow-md transition-shadow">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-sm font-medium text-gray-500">{{ $label }}</p>
            <p class="text-2xl font-bold {{ $style['value'] }} mt-1 tracking-tight">{{ $value }}</p>
        </div>
        @if ($icon)
            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $style['iconBg'] }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" />
                </svg>
            </span>
        @endif
    </div>
    @if ($subtext)
        <p class="text-xs text-gray-500 mt-3">{{ $subtext }}</p>
    @endif
</div>
