import defaultTheme from 'tailwindcss/defaultTheme';

/**
 * Tailwind khusus website publik (resources/css/site.css).
 * Token warna dan font diambil dari DESIGN.md. Sistem internal memakai tailwind.config.js.
 */
export default {
    content: [
        './resources/views/situs/**/*.blade.php',
        './resources/js/site/**/*.{js,jsx}',
    ],
    theme: {
        extend: {
            colors: {
                malam: '#0B2D72',
                krem: '#F6E7BC',
                kertas: '#FBF6E8',    // krem yang diencerkan: latar halaman
                kuning: '#F9CA39',
                langit: '#186FB1',
                sirkuit: '#0AC4E0',
                tinta: '#1E2A44',
                redup: '#4A5670',     // teks sekunder di atas krem (5.98:1)
                kabut: '#C9D6EE',     // teks sekunder di atas malam (8.78:1)
            },
            fontFamily: {
                judul: ['"Plus Jakarta Sans Variable"', ...defaultTheme.fontFamily.sans],
                sans: ['"Plus Jakarta Sans Variable"', ...defaultTheme.fontFamily.sans],
                padat: ['"Barlow Condensed"', '"Arial Narrow"', 'Impact', ...defaultTheme.fontFamily.sans],
                miring: ['"Instrument Serif"', 'Georgia', ...defaultTheme.fontFamily.serif],
                mono: ['"JetBrains Mono Variable"', ...defaultTheme.fontFamily.mono],
            },
            borderRadius: {
                kartu: '16px',
                tombol: '12px',
            },
            boxShadow: {
                // bayangan keras "stiker" dari poster Instagram MyRobo (DESIGN.md, motif 1)
                stiker: '0 4px 0 0 #0B2D72',
                // satu-satunya bayangan lembut: memisahkan navbar mengambang dari bagian putih di bawahnya
                navbar: '0 2px 10px 0 rgb(11 45 114 / 0.10)',
                'stiker-tekan': '0 2px 0 0 #0B2D72',
            },
            maxWidth: {
                situs: '1200px',
            },
        },
    },
    // nama kelas yang dirangkai di Blade tidak terbaca pemindai Tailwind
    safelist: [{ pattern: /^(berkas--[0-3]|ganti--[0-2]|tombol--(putih|garis))$/ }],
    plugins: [],
};
