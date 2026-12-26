{{-- Kepala bagian: nomor bab dan topik (opsional), judul dengan *kata miring*, lalu sub atau tautan --}}
@php $nomor ??= null; $sub ??= null; $tautan ??= null; @endphp
<div class="kepala {{ $sub || $tautan ? 'kepala--dua' : '' }}">
    <div class="min-w-0">
        @if($nomor)
        <div class="kepala__bab" aria-hidden="true">
            <span class="kepala__no">{{ str_pad($nomor, 2, '0', STR_PAD_LEFT) }}</span>
            <span class="kepala__topik">{{ $topik }}</span>
        </div>
        @endif
        <h2 id="{{ $id }}" class="judul-bagian" data-pecah>{!! preg_replace('/\*(.+?)\*/', '<em>$1</em>', e($judul)) !!}</h2>
    </div>
    @if($sub || $tautan)
    <div class="flex flex-col items-start gap-4">
        @if($sub)<p class="kepala__sub">{{ $sub }}</p>@endif
        @if($tautan)<a href="{{ $tautan[0] }}" class="tautan">{{ $tautan[1] }}</a>@endif
    </div>
    @endif
</div>
