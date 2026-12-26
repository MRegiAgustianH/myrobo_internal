// Kerangka (skeleton) saat menunggu. Isi halaman datang jadi dari server, jadi yang ditunggu pengunjung
// adalah (1) jeda setelah tautan diklik dan (2) foto yang belum selesai diunduh.
const TUNDA_MS = 150;     // halaman yang terbuka lebih cepat dari ini tidak menampilkan kerangka (tidak berkedip)
const BATAS_MS = 20000;   // navigasi gagal atau dibatalkan: kembalikan halaman semula

export function jenisHalaman(pathname) {
    const jalur = pathname.replace(/^\/en(?=\/|$)/, '').replace(/^\/|\/$/g, '');
    if (jalur === '') return 'beranda';
    if (/^kompetisi\/[^/]+$/.test(jalur)) return 'kompetisi-detail';
    return jalur;
}

let lapisan;
let pewaktu = [];

function tutup() {
    pewaktu.forEach(clearTimeout);
    pewaktu = [];
    lapisan?.remove();
    lapisan = undefined;
}

function tampilkan(templat) {
    lapisan = document.createElement('div');
    lapisan.className = 'kerangka';
    lapisan.setAttribute('role', 'status');
    lapisan.setAttribute('aria-label', document.documentElement.lang === 'en' ? 'Loading page' : 'Memuat halaman');
    lapisan.append(templat.content.cloneNode(true));
    document.body.append(lapisan);
}

function saatKlik(e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const a = e.target.closest?.('a[href]');
    if (!a || (a.target && a.target !== '_self') || a.hasAttribute('download')) return;
    const url = new URL(a.href, location.href);
    if (url.origin !== location.origin) return;
    if (url.pathname === location.pathname && url.search === location.search) return;   // jangkar di halaman ini
    const templat = document.querySelector(`template[data-kerangka="${CSS.escape(jenisHalaman(url.pathname))}"]`);
    if (!templat) return;
    tutup();
    pewaktu = [setTimeout(() => tampilkan(templat), TUNDA_MS), setTimeout(tutup, BATAS_MS)];
}

export function pasangKerangka() {
    document.addEventListener('click', saatKlik);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') tutup(); });
    window.addEventListener('pageshow', (e) => { if (e.persisted) tutup(); });   // tombol Kembali

    // foto: latar berkilau sampai selesai dimuat; load/error tidak menggelembung, jadi ditangkap di fase capture
    const selesai = (e) => e.target.classList?.remove('gambar-memuat');
    document.addEventListener('load', selesai, true);
    document.addEventListener('error', selesai, true);
    document.querySelectorAll('main img').forEach((img) => {
        if (!img.complete && !img.closest('[data-pulau="hero"]') && !img.src.endsWith('maskot.webp')) img.classList.add('gambar-memuat');
    });
}
