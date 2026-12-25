// Gerak saat digulir (DESIGN.md, MOTION 3): garis sirkuit di "Cara kami mengajar" tergambar
// mengikuti gulir, untuk menunjukkan urutan langkah. Tidak berjalan saat reduced-motion;
// tanpa JS garisnya tampil utuh.
import { gerakMinimal } from './kemampuan.js';

export async function pasangGerak() {
    const alur = document.querySelectorAll('[data-gerak="alur"]');
    if (!alur.length || gerakMinimal()) return;

    const [{ gsap }, { ScrollTrigger }] = await Promise.all([import('gsap'), import('gsap/ScrollTrigger')]);
    gsap.registerPlugin(ScrollTrigger);
    const desktop = window.matchMedia('(min-width: 768px)').matches;

    alur.forEach((ol) => {
        const garis = ol.querySelector('[data-gerak-garis]');
        if (!garis) return;
        gsap.fromTo(garis, desktop ? { scaleX: 0 } : { scaleY: 0 }, {
            ...(desktop ? { scaleX: 1 } : { scaleY: 1 }),
            ease: 'none',
            scrollTrigger: { trigger: ol, start: 'top 75%', end: 'bottom 55%', scrub: 0.5 },
        });
    });
}
