@props(['status'])

@php
    $classes = match ($status) {
        'completed', 'paid', 'active' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'pending_payment', 'awaiting_verification', 'pending', 'processing' => 'bg-amber-50 text-amber-700 border-amber-200',
        'shipped' => 'bg-blue-50 text-blue-700 border-blue-200',
        'cancelled', 'failed', 'disputed', 'rejected', 'suspended', 'refunded' => 'bg-red-50 text-red-700 border-red-200',
        default => 'bg-gray-100 text-gray-700 border-gray-200',
    };
@endphp

<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $classes }}">
    {{ $status }}
</span>
