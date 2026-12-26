@props([
    'label',
    'value',
    'icon',
    'caption' => null,
    'href' => null,
    'linkText' => null,
    'size' => 'md',
    'valueClass' => 'text-gray-900',
])

@php
    $padding = $size === 'lg' ? 'p-5 sm:p-6' : 'p-4 sm:p-5';
    $valueSize = $size === 'lg' ? 'text-2xl md:text-3xl' : 'text-xl sm:text-2xl';
@endphp

<div {{ $attributes->merge(['class' => "bg-white rounded-xl $padding border border-gray-200 shadow-sm hover:shadow-md transition-shadow duration-200"]) }}>
    <div class="flex items-start justify-between gap-3 {{ $size === 'lg' ? 'mb-4' : '' }}">
        <div class="min-w-0">
            <p class="text-xs text-gray-500 font-medium uppercase tracking-wide">{{ $label }}</p>
            @if($caption)
            <p class="text-xs text-gray-400 mt-1">{{ $caption }}</p>
            @endif
            @if($size !== 'lg')
            <p class="{{ $valueSize }} font-semibold leading-tight tabular-nums mt-1 break-words {{ $valueClass }}">{{ $value }}</p>
            @endif
        </div>
        <div class="p-2.5 rounded-lg bg-gray-100 shrink-0">
            <i data-feather="{{ $icon }}" class="w-5 h-5 text-gray-600"></i>
        </div>
    </div>

    @if($size === 'lg')
    <p class="{{ $valueSize }} font-semibold leading-tight tabular-nums {{ $valueClass }}">{{ $value }}</p>
    @endif

    @if($href)
    <a href="{{ $href }}" class="inline-flex items-center gap-1 mt-3 text-xs text-gray-600 hover:text-gray-900 font-medium hover:underline">
        {{ $linkText ?? 'Lihat Detail' }}
        <i data-feather="arrow-right" class="w-3 h-3"></i>
    </a>
    @endif
</div>
