// Kode QR WhatsApp di footer, khusus layar md ke atas (di HP tombol biasa lebih berguna).
// Pembuat QR baru dimuat saat footer mendekati layar; kalau gagal, blok QR tetap tersembunyi.
const TEPI = 4; // zona kosong minimum menurut standar QR (dalam modul)

export function pasangKodeQr() {
    const blok = document.querySelector('[data-qr]');
    if (!blok || !('IntersectionObserver' in window)) return;

    // blok masih tersembunyi (tanpa ukuran), jadi yang diamati footernya
    const pengamat = new IntersectionObserver(async ([e]) => {
        if (!e.isIntersecting || !window.matchMedia('(min-width: 768px)').matches) return;
        pengamat.disconnect();
        try {
            const { default: qrcode } = await import('qrcode-generator');
            const qr = qrcode(0, 'L');
            qr.addData(blok.dataset.qr);
            qr.make();
            const wadah = blok.querySelector('[data-qr-gambar]');
            wadah.innerHTML = gambarSvg(qr);
            // tepat 3px per modul: ukuran pecahan membuat modul tidak rata dan QR gagal dipindai
            wadah.style.width = `${(qr.getModuleCount() + TEPI * 2) * 3}px`;
            blok.hidden = false;
        } catch (galat) {
            console.warn('[qr] gagal dibuat:', galat);
        }
    }, { rootMargin: '400px' });
    pengamat.observe(blok.closest('footer'));
}

function gambarSvg(qr) {
    const n = qr.getModuleCount();
    let d = '';
    for (let b = 0; b < n; b++) {
        for (let k = 0; k < n; k++) if (qr.isDark(b, k)) d += `M${k + TEPI} ${b + TEPI}h1v1h-1z`;
    }
    const sisi = n + TEPI * 2;
    return `<svg viewBox="0 0 ${sisi} ${sisi}" class="block w-full h-auto" shape-rendering="crispEdges" aria-hidden="true"><path fill="#0B2D72" d="${d}"/></svg>`;
}
