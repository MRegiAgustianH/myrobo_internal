// Entry website publik. Isi halaman sudah lengkap dari server (Blade);
// file ini hanya menambahkan interaksi. React, three.js, GSAP, dan Leaflet dimuat terpisah saat dibutuhkan.
import './menu.js';
import { pasangPulau } from './pasang-pulau.js';
import { pasangAngka } from './angka.js';
import { pasangPeta } from './peta.js';
import { pasangGerak } from './gerak.js';

pasangPulau('hero', () => import('./pulau/Hero.jsx'), { segera: true });
pasangPulau('kursus', () => import('./pulau/JalurKursus.jsx'));
pasangPulau('galeri', () => import('./pulau/Galeri.jsx'));
pasangAngka();
pasangPeta();
pasangGerak();
