{{-- Tombol bulat. $gaya: '' (kuning, untuk WhatsApp), 'putih', atau 'garis' (di atas latar gelap) --}}
@php $wa = str_starts_with($url, 'https://wa.me/'); $gaya ??= ''; $aria ??= null; $kelas ??= ''; @endphp
<a href="{{ $url }}" @if($wa) target="_blank" rel="noopener" @endif @if($aria) aria-label="{{ $aria }}" @endif class="tombol {{ $gaya ? "tombol--$gaya" : '' }} {{ $kelas }}">
    <span>{{ $teks }}</span>
    <span class="tombol__ikon">@include('situs.partials.ikon', ['nama' => $wa ? 'whatsapp' : 'kanan', 'kelas' => 'w-5 h-5'])</span>
</a>
