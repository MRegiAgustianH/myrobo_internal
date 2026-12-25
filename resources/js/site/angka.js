// Angka di pita "MyRobo dalam angka" berhitung naik sekali saat terlihat.
// Nilai akhir sudah ada di HTML; tanpa JS atau dengan reduced-motion angka langsung tampil.
import { gerakMinimal } from './kemampuan.js';

export function pasangAngka() {
    const semua = document.querySelectorAll('[data-angka-nilai]');
    if (!semua.length || gerakMinimal() || !('IntersectionObserver' in window)) return;

    const pengamat = new IntersectionObserver((entri) => {
        entri.forEach(({ isIntersecting, target }) => {
            if (!isIntersecting) return;
            pengamat.unobserve(target);
            const teks = target.textContent.trim();
            const cocok = teks.match(/^(\d[\d.,]*)(.*)$/);
            if (!cocok) return;
            const akhir = Number(cocok[1].replace(/[.,]/g, ''));
            const akhiran = cocok[2];
            if (!Number.isFinite(akhir) || akhir === 0) return;
            const format = new Intl.NumberFormat(document.documentElement.lang === 'en' ? 'en-US' : 'id-ID');
            const mulai = performance.now();
            const durasi = 1200;
            target.setAttribute('aria-label', teks);   // pembaca layar langsung mendapat nilai akhir
            const langkah = (t) => {
                const p = Math.min((t - mulai) / durasi, 1);
                const mulus = 1 - Math.pow(1 - p, 3);
                target.textContent = format.format(Math.round(akhir * mulus)) + akhiran;
                if (p < 1) requestAnimationFrame(langkah);
                else target.textContent = teks;
            };
            requestAnimationFrame(langkah);
        });
    }, { threshold: 0.6 });
    semua.forEach((el) => pengamat.observe(el));
}
