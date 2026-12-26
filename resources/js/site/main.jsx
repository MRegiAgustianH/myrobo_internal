// Entry website publik. Isi halaman sudah lengkap dari server (Blade);
// file ini hanya menambahkan interaksi. React, three.js, GSAP, dan Leaflet dimuat terpisah saat dibutuhkan.
import './menu.js';
import { pasangPulau } from './pasang-pulau.js';
import { pasangPeta } from './peta.js';
import { pasangGerak } from './gerak.js';
import { pasangKodeQr } from './kode-qr.js';
import { pasangKerangka } from './kerangka.js';
import { pasangTombolWa } from './tombol-wa.js';
import { pasangKartuEvent } from './kartu-event.js';

pasangKerangka();

pasangPulau('hero', () => import('./pulau/Hero.jsx'), { segera: true });
pasangPulau('kursus', () => import('./pulau/JalurKursus.jsx'));
pasangPulau('galeri', () => import('./pulau/Galeri.jsx'));
pasangPeta();
pasangGerak();
pasangKodeQr();
pasangTombolWa();
pasangKartuEvent();
