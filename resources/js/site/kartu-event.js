// Kartu event di pojok beranda: muncul sebentar setelah halaman dibuka, tanpa menutupi isi atau mengambil fokus.
const TUNDA_MS = 4000;
const KUNCI = 'myrobo-event-ditutup';

// localStorage bisa diblokir peramban; kartu tetap berfungsi, hanya tidak diingat.
const baca = () => { try { return (localStorage.getItem(KUNCI) ?? '').split(',').filter(Boolean); } catch { return []; } };
const simpan = (id) => { try { localStorage.setItem(KUNCI, [...baca(), id].slice(-20).join(',')); } catch { /* diblokir */ } };

export function pasangKartuEvent() {
    const kartu = document.querySelector('[data-kartu-event]');
    const bagian = document.getElementById('event');
    if (!kartu || !bagian || baca().includes(kartu.dataset.kartuEvent)) return;

    const pewaktu = setTimeout(() => { kartu.hidden = false; }, TUNDA_MS);
    const selesai = () => { clearTimeout(pewaktu); kartu.hidden = true; pengamat?.disconnect(); };

    // pengunjung sudah melihat bagian event: kartu tidak diperlukan lagi di kunjungan ini
    const pengamat = 'IntersectionObserver' in window
        ? new IntersectionObserver(([e]) => { if (e.isIntersecting) selesai(); }, { rootMargin: '-30% 0px' })
        : undefined;
    pengamat?.observe(bagian);

    kartu.querySelector('a').addEventListener('click', selesai);
    kartu.querySelector('[data-tutup]').addEventListener('click', () => { simpan(kartu.dataset.kartuEvent); selesai(); });
}
