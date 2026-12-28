// Entry website publik. Isi halaman sudah lengkap dari server (Blade);
// file ini hanya menambahkan interaksi. React, three.js, GSAP, dan Leaflet dimuat terpisah saat dibutuhkan.
import './menu.js';
import { pasangPulau } from './pasang-pulau.js';
import { pasangPeta } from './peta.js';
import { pasangPilih } from './pilih.js';
import { pasangGerak } from './gerak.js';
import { pasangKodeQr } from './kode-qr.js';
import { pasangKerangka } from './kerangka.js';
import { pasangTombolWa } from './tombol-wa.js';
import { pasangKartuEvent } from './kartu-event.js';

// banner hanya dipanggil dari Blade (Vite::asset), jadi didaftarkan di sini supaya ikut hasil build
import.meta.glob('../../images/situs/banner-{960,1920}.webp', { eager: true, query: '?url', import: 'default' });

pasangKerangka();

pasangPulau('hero', () => import('./pulau/Hero.jsx'), { segera: true });
pasangPulau('galeri', () => import('./pulau/Galeri.jsx'));
pasangPeta();
pasangPilih();
pasangGerak();
pasangKodeQr();
pasangTombolWa();
pasangKartuEvent();
