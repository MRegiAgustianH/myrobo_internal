{{-- Pengganti foto sampai tim mengunggah foto asli lewat panel. $i = urutan (mulai 0) --}}
<div class="ganti ganti--{{ $i % 3 }}" aria-hidden="true">
    <svg class="ganti__pola" viewBox="0 0 400 260" preserveAspectRatio="xMidYMid slice" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M250 30l34 20v40l-34 20-34-20V50zM318 70l34 20v40l-34 20-34-20V90zM250 110l34 20v40l-34 20-34-20v-40zM60 190h70l26 26h90M20 150h60l20 20M352 90h60M216 170h-50l-20-20"/>
        <circle cx="60" cy="190" r="5"/><circle cx="146" cy="150" r="5"/><circle cx="246" cy="216" r="5"/><circle cx="318" cy="70" r="5"/>
    </svg>
    <span class="ganti__no">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
    <img class="ganti__maskot" src="{{ asset('images/situs/maskot.webp') }}" alt="" width="440" height="533" loading="lazy">
</div>
