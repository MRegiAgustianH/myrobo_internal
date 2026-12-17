@props([
    'title',
    'icon',
    'links' => [],
])

<div {{ $attributes->merge(['class' => 'bg-white rounded-xl border border-gray-200 shadow-sm']) }}>
    <div class="p-5 sm:p-6">
        <h3 class="font-semibold text-base text-gray-800 mb-4 flex items-center gap-3">
            <span class="p-2 rounded-lg bg-gray-100">
                <i data-feather="{{ $icon }}" class="w-4 h-4 text-gray-600"></i>
            </span>
            {{ $title }}
        </h3>

        <div class="divide-y divide-gray-100 border border-gray-100 rounded-lg">
            @foreach($links as $label => $url)
            <a href="{{ $url }}"
               class="flex justify-between items-center px-3 py-2.5 text-sm text-gray-700 hover:bg-gray-50 hover:text-gray-900 transition-colors group/item">
                <span class="font-medium">{{ $label }}</span>
                <i data-feather="chevron-right" class="w-4 h-4 text-gray-400 group-hover/item:translate-x-0.5 transition-transform"></i>
            </a>
            @endforeach
        </div>
    </div>
</div>
