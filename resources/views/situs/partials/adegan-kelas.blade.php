{{-- Ruang kelas robotik bergaris di belakang maskot (dekoratif). Digambar pada 1440x460, skalanya
     mengikuti tinggi adegan dan selalu di tengah: layar sempit memotong sisi kiri-kanan (jadi benda terpenting
     diletakkan dekat maskot), layar lebar hanya memanjangkan lantai. Bagian atas tidak pernah terpotong. --}}
<svg class="absolute bottom-0 left-1/2 -translate-x-1/2 h-full w-auto max-w-none aspect-[1440/460] overflow-visible" viewBox="0 0 1440 460" fill="none"
     stroke="#C9D6EE" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    {{-- lantai --}}
    <path d="M-2000 350h5440v112H-2000z" fill="#0F4286" stroke="none"/>
    <g stroke-opacity=".35">
        <path d="M-2000 350h5440M-2000 392h5440"/>
        <path d="M-190 350l-370 110M30 350l-280 110M250 350L60 460M470 350L370 460M970 350l100 110M1190 350l190 110M1410 350l280 110M1630 350l370 110"/>
    </g>

    <g stroke-opacity=".75" fill="#0F3F84">
        {{-- papan tulis dengan gambar rangkaian --}}
        <rect x="70" y="70" width="250" height="150" rx="10"/>
        <path d="M90 220v14h210v-14" fill="none"/>
        <g stroke="#0AC4E0" fill="none">
            <path d="M105 115h50l22 22h60M105 175h40l18-18M237 137v38h45"/>
            <circle cx="105" cy="115" r="5"/><circle cx="237" cy="137" r="5"/><circle cx="105" cy="175" r="5"/><circle cx="282" cy="175" r="5"/>
        </g>

        {{-- kotak komponen di lantai --}}
        <path d="M95 330h140l-10 62H105z"/>
        <path d="M88 316h154v16H88z"/>
        <path d="M118 316l10-26 20 6-6 20M168 316v-34h18v34" />
        <circle cx="210" cy="302" r="13"/><circle cx="210" cy="302" r="4"/>

        {{-- meja rakit --}}
        <path d="M352 262h226v16H352z"/>
        <path d="M368 278l-10 110M562 278l10 110M364 322h202" fill="none"/>
        {{-- robot beroda di atas meja --}}
        <rect x="398" y="204" width="92" height="36" rx="8"/>
        <rect x="420" y="178" width="42" height="26" rx="6"/>
        <path d="M441 178v-18" fill="none"/><circle cx="441" cy="155" r="5"/>
        <circle cx="431" cy="191" r="3"/><circle cx="451" cy="191" r="3"/>
        <circle cx="416" cy="246" r="16"/><circle cx="416" cy="246" r="5"/>
        <circle cx="472" cy="246" r="16"/><circle cx="472" cy="246" r="5"/>
        {{-- obeng dan baut --}}
        <path d="M512 256h34M546 251h16v10h-16z"/>

        {{-- meja laptop --}}
        <path d="M862 262h226v16H862z"/>
        <path d="M878 278l-10 110M1072 278l10 110M874 322h202" fill="none"/>
        <path d="M898 188h104a6 6 0 0 1 6 6v60H892v-60a6 6 0 0 1 6-6z"/>
        <path d="M880 254h140v8H880z"/>
        <path d="M912 208h26M912 222h44M912 236h32M968 208h20" fill="none"/>
        {{-- lengan robot --}}
        <path d="M1034 246h38v16h-38z"/>
        <path d="M1053 246v-34l-26-28" fill="none" stroke-width="7"/>
        <circle cx="1053" cy="212" r="7"/><circle cx="1027" cy="184" r="6"/>
        <path d="M1027 184l-20-2M1007 182l-9-8M1007 182l-7 10" fill="none"/>

        {{-- rak piala --}}
        <path d="M1160 60h210v328h-210z"/>
        <path d="M1160 162h210M1160 270h210" fill="none"/>
        <path d="M1192 92h36v16a18 18 0 0 1-36 0zM1210 126v18M1196 152h28M1192 98h-10c0 12 4 18 12 18M1228 98h10c0 12-4 18-12 18"/>
        <path d="M1290 104h30v12a15 15 0 0 1-30 0zM1305 131v13M1293 152h24"/>
        <path d="M1180 206h48v56h-48zM1236 194h26v68h-26zM1270 214h22v48h-22z"/>
        <circle cx="1330" cy="240" r="22"/><circle cx="1330" cy="240" r="7"/>
        <path d="M1184 320h76v60h-76zM1274 304h72v76h-72z"/>
        <path d="M1206 336h32M1294 324h32" fill="none"/>
    </g>
</svg>
