{{-- Tulisan "myrobo" dari logo resmi: digambar ulang sebagai garis dan elips yang dicocokkan ke banner-hero.png,
     bukan font. Gradasi memakai koordinat gambar supaya menyambung di semua huruf. Dekoratif.
     Hanya separuh atas yang tampil (tinggi viewBox 261 dari 522), terpotong tepi bawah halaman. --}}
<svg class="{{ $kelas ?? '' }}" data-merek viewBox="22 16 1668 261" aria-hidden="true" focusable="false">
    <defs>
        <linearGradient id="gradasi-merek" gradientUnits="userSpaceOnUse" x1="0" y1="16" x2="0" y2="538">
            <stop offset="0" stop-color="#FFFFFF"/><stop offset="1" stop-color="#C9D6EE"/>
        </linearGradient>
    </defs>
    <g stroke="url(#gradasi-merek)" stroke-width="53" fill="none">
        <path d="M48.5 403.5V256C48.5 205 81 174.5 123 174.5C173 174.5 180 230 218.5 230C257 230 264 174.5 314 174.5C356 174.5 388.5 205 388.5 256V403.5"/>
        <path d="M468.5 160V256C468.5 332 530 382.5 618 382.5"/>
        <path d="M641 160V398C641 460 604 512 555 512" stroke-width="51.5"/>
        <path d="M733 403.5V248C733 205 768 174.5 820 175"/>
    </g>
    <path fill="url(#gradasi-merek)" fill-rule="evenodd" d="M1137 16h54v260h-54z"/>
    <path fill="url(#gradasi-merek)" fill-rule="evenodd" d="M847 276a131.5 128 0 1 0 263 0a131.5 128 0 1 0-263 0zM903.5 276a75 80 0 1 0 150 0a75 80 0 1 0-150 0zM1137 276a131.5 128 0 1 0 263 0a131.5 128 0 1 0-263 0zM1193.5 276a75 80 0 1 0 150 0a75 80 0 1 0-150 0zM1427 276a131.5 128 0 1 0 263 0a131.5 128 0 1 0-263 0zM1483.5 276a75 80 0 1 0 150 0a75 80 0 1 0-150 0z"/>
</svg>
