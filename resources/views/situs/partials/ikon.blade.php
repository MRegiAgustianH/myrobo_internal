{{-- Set ikon kecil website publik (garis 2px, sudut membulat). Hanya untuk tautan/kontrol, bukan hiasan fitur. --}}
@php
    $kelas = $kelas ?? 'w-5 h-5';
    $isi = [
        'whatsapp'  => '<path d="M3.5 20.5l1.2-4.2A8.5 8.5 0 1 1 8 19.6z"/><path d="M9 8.6c.2-.5.5-.6.8-.6h.5c.2 0 .4.1.5.4l.7 1.6c.1.3 0 .5-.1.7l-.5.6c.6 1.2 1.6 2.2 2.8 2.8l.6-.5c.2-.2.4-.2.7-.1l1.6.7c.3.1.4.3.4.5v.5c0 .3-.1.6-.6.8-.6.3-1.7.5-3.3-.3a9 9 0 0 1-3.8-3.8c-.8-1.6-.6-2.7-.3-3.3z"/>',
        'instagram' => '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="0.6" fill="currentColor"/>',
        'tiktok'    => '<path d="M14 3.5v10.8a3.7 3.7 0 1 1-3.7-3.7"/><path d="M14 3.5c.4 2.6 2.2 4.3 4.8 4.5"/>',
        'youtube'   => '<rect x="2.5" y="5.5" width="19" height="13" rx="4"/><path d="M10.2 9.2l4.6 2.8-4.6 2.8z"/>',
        'facebook'  => '<path d="M14.5 21v-7.5h2.6l.4-3h-3V8.6c0-.9.3-1.5 1.6-1.5h1.6V4.4c-.3 0-1.2-.1-2.3-.1-2.3 0-3.9 1.4-3.9 4v2.2H9v3h2.5V21"/>',
        'pin'       => '<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.4"/>',
        'jam'       => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'email'     => '<rect x="3" y="5.5" width="18" height="13" rx="2.5"/><path d="M3.5 7l8.5 6 8.5-6"/>',
        'menu'      => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'tutup'     => '<path d="M6 6l12 12M18 6L6 18"/>',
        'kiri'      => '<path d="M14.5 5.5L8 12l6.5 6.5"/>',
        'kanan'     => '<path d="M9.5 5.5L16 12l-6.5 6.5"/>',
        'bahasa'    => '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.4 2.5 3.4 5.4 3.4 8.5s-1 6-3.4 8.5c-2.4-2.5-3.4-5.4-3.4-8.5s1-6 3.4-8.5z"/>',
    ][$nama] ?? '';
@endphp
<svg class="{{ $kelas }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $isi !!}</svg>
