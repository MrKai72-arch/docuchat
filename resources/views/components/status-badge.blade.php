@props(['status'])

@php
    [$label, $classes] = match ($status) {
        'ready' => ['Sedia', 'bg-green-100 text-green-800 ring-green-600/20'],
        'processing' => ['Sedang diproses', 'bg-amber-100 text-amber-800 ring-amber-600/20 animate-pulse'],
        'failed' => ['Gagal', 'bg-red-100 text-red-800 ring-red-600/20'],
        default => ['Menunggu', 'bg-gray-100 text-gray-700 ring-gray-500/20'],
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset whitespace-nowrap {$classes}"]) }}>
    {{ $label }}
</span>
