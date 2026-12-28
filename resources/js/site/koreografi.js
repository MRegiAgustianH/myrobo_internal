// Koreografi gulir mengikuti template BAYU. Bagian panjang memakai position: sticky (bukan pin ScrollTrigger),
// jadi tata letaknya tetap milik CSS. Hanya berjalan bila .motion aktif.
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { SplitText } from 'gsap/SplitText';

gsap.registerPlugin(ScrollTrigger, SplitText);
ScrollTrigger.config({ ignoreMobileResize: true });

const $ = (s, c = document) => c.querySelector(s);
const $$ = (s, c = document) => [...c.querySelectorAll(s)];
const jepit = gsap.utils.clamp(0, 1);
let lenis = null;
let SCRUB = 0.15;

const keY = (y) => (lenis ? lenis.scrollTo(y, { duration: 0.9 }) : window.scrollTo({ top: y, behavior: 'smooth' }));

async function gulirHalus() {
    if (window.matchMedia('(pointer: coarse)').matches) return;
    try {
        const { default: Lenis } = await import('lenis');
        lenis = new Lenis({ lerp: 0.12, anchors: { offset: -104 } });
    } catch { return; }   // tanpa Lenis halaman tetap digulir biasa
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add((t) => lenis.raf(t * 1000));
    gsap.ticker.lagSmoothing(0);
    SCRUB = true;
    // galeri dan menu HP mengunci body: Lenis ikut berhenti
    new MutationObserver(() => (document.body.classList.contains('overflow-hidden') ? lenis.stop() : lenis.start()))
        .observe(document.body, { attributes: true, attributeFilter: ['class'] });
}

/** Letak elemen terhadap leluhurnya, tanpa pengaruh transform. */
function letak(el, leluhur) {
    let x = 0, y = 0;
    for (let n = el; n && n !== leluhur; n = n.offsetParent) { x += n.offsetLeft; y += n.offsetTop; }
    return { x, y, w: el.offsetWidth, h: el.offsetHeight };
}

/** clip-path seukuran celah di poster, dan clip-path hampir selayar penuh. */
function bingkai(panggung, celah) {
    const c = letak(celah, panggung);
    return `inset(${c.y}px ${panggung.offsetWidth - c.x - c.w}px ${panggung.offsetHeight - c.y - c.h}px ${c.x}px round 20px)`;
}
const penuh = () => { const t = window.innerWidth < 760 ? 8 : 14; return `inset(${t}px ${t}px ${t}px ${t}px round 20px)`; };

function hero(el) {
    const panggung = $('.hero__panggung', el), layar = $('[data-layar]', el), celah = $('[data-celah]', el);
    const banner = $('.hero__banner', el), isi = $('[data-hero-isi]', el), maskot = $('.hero__maskot', el);
    // titik pusat gambar (data-pusat) dijaga tetap di tengah bingkai
    const pusat = 0.5 - Number(banner.dataset.pusat || 0.5);
    const geser = (lebarGambar, lebarBingkai) => Math.min(pusat * lebarGambar, Math.max(0, (lebarGambar - lebarBingkai) / 2));
    const awal = () => {
        const c = letak(celah, panggung), W = banner.offsetWidth;
        const s = Math.max(c.w / W, c.h / (W / 2));
        return { s, x: c.x + c.w / 2 - panggung.offsetWidth / 2 + geser(s * W, c.w), y: c.y + c.h / 2 - panggung.offsetHeight / 2 };
    };
    const tl = gsap.timeline({
        defaults: { ease: 'none' },
        scrollTrigger: {
            trigger: el, start: 'top top', end: 'bottom bottom', scrub: SCRUB, invalidateOnRefresh: true,
            onUpdate: (s) => layar.classList.toggle('hidup', s.progress > 0.42),
            onRefresh: (s) => layar.classList.toggle('hidup', s.progress > 0.42),
        },
    });
    tl.fromTo(layar, { clipPath: () => bingkai(panggung, celah) }, { clipPath: penuh, duration: 0.6, ease: 'power2.inOut' }, 0)
        .fromTo(banner, { xPercent: -50, yPercent: -50, scale: () => awal().s, x: () => awal().x, y: () => awal().y },
            { scale: 1, x: () => geser(banner.offsetWidth, panggung.offsetWidth), y: 0, duration: 0.6, ease: 'power2.inOut' }, 0)
        .to($$('[data-terbang="atas"]', el), { y: -80, opacity: 0, duration: 0.36 }, 0)
        .to($$('[data-terbang="kiri"]', el), { x: -70, opacity: 0, duration: 0.3 }, 0)
        .to($$('[data-terbang="bawah"]', el), { y: 50, opacity: 0, duration: 0.3 }, 0)
        .fromTo($('.hero__buram', el), { opacity: 0 }, { opacity: 1, duration: 0.24 }, 0.36)
        .fromTo(maskot, { yPercent: 70, opacity: 0 }, { yPercent: 0, opacity: 1, duration: 0.36, ease: 'power3.out' }, 0.44)
        .addLabel('isi', 0.48);
    // satu tween per elemen: dengan stagger hanya elemen pertama yang disembunyikan sebelum digulir
    [...isi.children].forEach((e, i) => tl.fromTo(e, { y: 46, opacity: 0 }, { y: 0, opacity: 1, duration: 0.26, ease: 'power3.out' }, `isi+=${i * 0.07}`));
    tl.to({}, { duration: 0.08 });
    layar.classList.add('siap');
    // tombol di dalam layar bisa dicapai keyboard walau posternya belum digulir
    const buka = () => { if (tl.scrollTrigger.progress < 0.9) keY(tl.scrollTrigger.end); };
    $$('a', isi).forEach((a) => a.addEventListener('focus', buka));
    layar.addEventListener('click', (e) => { if (!e.target.closest('a')) buka(); });
}

function bedah(el) {
    const panggung = $('.bedah__panggung', el), layar = $('[data-layar]', el), celah = $('[data-celah]', el);
    const kamera = $('[data-kamera]', el), maskot = $('[data-bedah-maskot]', el), fokus = $('[data-fokus]', el);
    const hud = $('[data-hud]', el), maju = $('[data-maju]', el);
    const kartu = $$('.bedah__item', el), tombol = $$('.bedah__tombol button', el);
    const titik = kartu.map((k) => k.dataset.titik.split(',').map((v) => Number(v) / 100));
    const n = kartu.length;
    const MULAI = 90 / (90 + n * 48);   // porsi gulir untuk membesarkan layar; sisanya tur
    let kini = 0;

    const pilih = (i) => {
        if (i === kini) return;
        kini = i;
        kartu.forEach((k, j) => k.classList.toggle('nyala', i === j));
        tombol.forEach((t, j) => (i === j ? t.setAttribute('aria-current', 'true') : t.removeAttribute('aria-current')));
    };
    const letakTitik = (i) => ({ x: maskot.offsetWidth * titik[i][0], y: maskot.offsetHeight * titik[i][1] });
    const arahKamera = (i) => ({ x: (0.5 - titik[i][0]) * maskot.offsetWidth * 0.7, y: (0.5 - titik[i][1]) * maskot.offsetHeight * 0.5 });

    // di poster, maskot diperkecil dan ditaruh di tengah celah
    const awal = () => {
        const c = letak(celah, panggung), k = letak(kamera, panggung), m = letak(maskot, kamera);
        const s = Math.min(0.9, (c.h * 0.88) / m.h);
        // offsetLeft maskot belum termasuk translate -50%
        return {
            s,
            x: c.x + c.w / 2 - (k.x + k.w / 2) - s * (m.x - k.w / 2),
            y: c.y + c.h * 0.54 - (k.y + k.h / 2) - s * (m.y + m.h / 2 - k.h / 2),
        };
    };

    const tl = gsap.timeline({
        defaults: { ease: 'none' },
        scrollTrigger: {
            trigger: el, start: 'top top', end: 'bottom bottom', scrub: SCRUB, invalidateOnRefresh: true,
            onUpdate: ({ progress }) => {
                const t = jepit((progress - MULAI) / (1 - MULAI));
                if (maju) maju.style.transform = `scaleX(${Math.max(1 / n, t)})`;
                pilih(Math.min(n - 1, Math.floor(t * n)));
                hud.classList.toggle('hidup', progress > MULAI * 0.85);
            },
        },
    });
    const bagi = (1 - MULAI) / n;
    tl.fromTo(layar, { clipPath: () => bingkai(panggung, celah) }, { clipPath: penuh, duration: MULAI * 0.86, ease: 'power2.inOut' }, 0)
        .to($('[data-bedah-kepala]', el), { y: -60, opacity: 0, duration: MULAI * 0.5 }, 0)
        .fromTo(kamera, { scale: () => awal().s, x: () => awal().x, y: () => awal().y }, { scale: 1.12, x: () => arahKamera(0).x, y: () => arahKamera(0).y, duration: MULAI, ease: 'power2.inOut' }, 0)
        .set(fokus, { x: () => letakTitik(0).x, y: () => letakTitik(0).y }, 0)
        .to(fokus, { opacity: 1, duration: MULAI * 0.2 }, MULAI * 0.8)
        .fromTo(hud, { opacity: 0, y: 40 }, { opacity: 1, y: 0, duration: MULAI * 0.3, ease: 'power2.out' }, MULAI * 0.7);
    for (let i = 1; i < n; i++) {
        const saat = MULAI + bagi * i - bagi * 0.3;
        tl.to(fokus, { x: () => letakTitik(i).x, y: () => letakTitik(i).y, duration: bagi * 0.6, ease: 'power2.inOut' }, saat)
            .to(kamera, { x: () => arahKamera(i).x, y: () => arahKamera(i).y, duration: bagi * 0.6, ease: 'power2.inOut' }, saat);
    }
    tl.to({}, { duration: 0.0001 }, 1);
    const tuju = (i) => {
        const { start, end } = tl.scrollTrigger;
        keY(start + (MULAI + bagi * (i + 0.5)) * (end - start));
    };
    tombol.forEach((t, i) => {
        t.addEventListener('click', () => tuju(i));
        t.addEventListener('focus', () => { if (!hud.classList.contains('hidup')) tuju(i); });
    });
}

function langkah(el) {
    const lebar = gsap.matchMedia();
    lebar.add('(min-width: 900px)', () => {
        const cetak = $$('.cetak', el), kartu = $$('.langkah__kartu', el);
        kartu[0]?.classList.add('nyala');
        kartu.forEach((k, i) => {
            gsap.fromTo(k, { x: 80 }, { x: 0, ease: 'power2.out', scrollTrigger: { trigger: k, start: 'top 95%', end: 'top 58%', scrub: SCRUB } });
            ScrollTrigger.create({ trigger: k, start: 'top 58%', end: 'bottom 58%', onToggle: (s) => s.isActive && kartu.forEach((x, j) => x.classList.toggle('nyala', i === j)) });
            if (!i) return;
            gsap.timeline({ defaults: { ease: 'none' }, scrollTrigger: { trigger: k, start: 'top 78%', end: 'top 40%', scrub: SCRUB } })
                .fromTo(cetak[i], { clipPath: 'polygon(122% 0%,122% 0%,100% 100%,100% 100%)' }, { clipPath: 'polygon(0% 0%,100% 0%,100% 100%,0% 100%)' }, 0)
                .fromTo($('.cetak__foto', cetak[i]).firstElementChild, { scale: 1.14, xPercent: 5 }, { scale: 1, xPercent: 0 }, 0);
        });
        return () => kartu.forEach((k) => k.classList.remove('nyala'));
    });
}

function rak(el) {
    const panggung = $('.rak__panggung', el), jendela = $('[data-rak-jendela]', el), jalur = $('[data-rak-jalur]', el);
    const garis = $('[data-rak-garis]', el), kini = $('[data-rak-kini]', el);
    const kupon = $$('.kupon', jalur), jumlah = $$('.kupon:not(.kupon--ajakan)', jalur).length;
    const lebar = gsap.matchMedia();
    // layar pendek tidak memuat kepala dan kartu sekaligus, jadi di sana rak tetap digeser biasa
    lebar.add('(min-width: 1024px) and (min-height: 600px)', () => {
        const jarak = () => Math.max(0, jalur.scrollWidth - document.documentElement.clientWidth);
        if (jarak() < 40) return undefined;
        jendela.scrollLeft = 0;
        el.classList.add('jalan');
        // isi kartu dari panel bisa lebih tinggi dari layar: jangan dipotong
        if (panggung.scrollHeight > window.innerHeight + 2) { el.classList.remove('jalan'); return undefined; }
        const ukur = () => { el.style.height = `${window.innerHeight + jarak()}px`; };
        ukur();
        ScrollTrigger.addEventListener('refreshInit', ukur);
        const geser = gsap.to(jalur, {
            x: () => -jarak(), ease: 'none',
            scrollTrigger: {
                trigger: el, start: 'top top', end: 'bottom bottom', scrub: SCRUB, invalidateOnRefresh: true,
                onUpdate: ({ progress }) => {
                    garis.style.transform = `scaleX(${progress})`;
                    kini.textContent = String(Math.min(jumlah, 1 + Math.floor(progress * jumlah))).padStart(2, '0');
                },
            },
        });
        kupon.forEach((k, i) => gsap.fromTo(k, { rotate: i % 2 ? 3 : -3, yPercent: 5 }, {
            rotate: 0, yPercent: 0, ease: 'none',
            scrollTrigger: { trigger: k, containerAnimation: geser, start: 'left right', end: 'center 62%', scrub: true },
        }));
        // Tab ke kartu di luar layar: gulir sampai kartunya terlihat
        const fokus = (e) => {
            const k = e.target.closest('.kupon');
            if (!k) return;
            const kotak = k.getBoundingClientRect();
            if (kotak.left >= 0 && kotak.right <= window.innerWidth) return;
            const st = geser.scrollTrigger;
            keY(st.start + gsap.utils.clamp(0, jarak(), k.offsetLeft - (window.innerWidth - k.offsetWidth) / 2));
        };
        panggung.addEventListener('focusin', fokus);
        return () => {
            panggung.removeEventListener('focusin', fokus);
            ScrollTrigger.removeEventListener('refreshInit', ukur);
            el.classList.remove('jalan');
            el.style.height = '';
        };
    });
}

function kecil() {
    $$('[data-gambar-garis]').forEach((g) => gsap.fromTo(g, { strokeDashoffset: 1 }, { strokeDashoffset: 0, ease: 'none', scrollTrigger: { trigger: g.closest('section'), start: 'top 95%', end: 'top 30%', scrub: SCRUB } }));

    $$('[data-arus]').forEach((kotak) => {
        const garis = $$('.arus__garis', kotak), jalur = $('[data-jalur]', kotak), maskot = $('.arus__maskot', kotak);
        const panjang = jalur.getTotalLength(), o = { p: 0 };
        const gambar = () => {
            garis.forEach((g) => { g.style.strokeDashoffset = 1 - o.p; });
            const t = jalur.getPointAtLength(panjang * o.p);
            const x = (t.x / 1440) * kotak.offsetWidth - maskot.offsetWidth / 2, y = (t.y / 220) * kotak.offsetHeight - maskot.offsetHeight * 0.86;
            maskot.style.transform = `translate(${x}px, ${y}px) rotate(${Math.sin(o.p * 22) * 9}deg)`;
        };
        gambar();
        gsap.to(o, { p: 1, ease: 'none', onUpdate: gambar, scrollTrigger: { trigger: kotak, start: 'top 95%', end: 'bottom 30%', scrub: SCRUB, onRefresh: gambar } });
    });

    $$('[data-tumpuk]').forEach((t) => {
        const isi = [...t.children];
        isi.forEach((li, i) => {
            if (!isi[i + 1] || getComputedStyle(li).position !== 'sticky') return;
            gsap.to(li.firstElementChild, { scale: 0.96, ease: 'none', scrollTrigger: { trigger: isi[i + 1], start: 'top bottom', end: 'top 120px', scrub: SCRUB } });
        });
    });

    $$('[data-potong]').forEach((p) => {
        const dari = [[-7, -9], [6, -3], [7, 9]];
        const tl = gsap.timeline({ scrollTrigger: { trigger: p, start: 'top 92%', end: 'center 52%', scrub: SCRUB } });
        [...p.children].forEach((g, i) => tl.fromTo(g, { xPercent: dari[i][0], yPercent: dari[i][1] }, { xPercent: 0, yPercent: 0, ease: 'power2.out' }, 0));
    });

    $$('[data-intip]').forEach((m) => gsap.fromTo(m, { yPercent: 80 }, { yPercent: 0, duration: 0.9, ease: 'back.out(1.5)', scrollTrigger: { trigger: m.closest('section'), start: 'top 55%', once: true } }));
}

function huruf(svg) {
    const h = $$('.huruf', svg);
    const jatuh = () => {
        gsap.killTweensOf(h);
        gsap.set(h, { y: -560, scaleX: 1, scaleY: 1, transformOrigin: '50% 100%' });
        gsap.to(h, { keyframes: [
            { y: 0, scaleY: 1.12, scaleX: 0.94, duration: 0.42, ease: 'power2.in' },
            { scaleY: 0.8, scaleX: 1.1, duration: 0.12, ease: 'power1.out' },
            { scaleY: 1, scaleX: 1, duration: 0.7, ease: 'elastic.out(1, 0.4)' },
        ], stagger: 0.07 });
    };
    // koneksi lambat: tulisannya sudah lama terlihat, jangan dihilangkan lagi untuk dijatuhkan
    if (svg.dataset.huruf === 'buka') { if (performance.now() < 2500) jatuh(); }
    else ScrollTrigger.create({ trigger: svg, start: 'top 97%', onEnter: jatuh });
}

function teks() {
    $$('[data-pecah]').forEach((el) => SplitText.create(el, {
        type: 'lines', mask: 'lines', linesClass: 'baris', autoSplit: true,
        onSplit: (s) => {
            s.masks.forEach((m) => m.classList.add('baris-mask'));
            el.classList.add('siap');
            return gsap.from(s.lines, { yPercent: 125, duration: 1, stagger: 0.09, ease: 'power4.out', scrollTrigger: { trigger: el, start: 'top 90%', once: true } });
        },
    }));
    $$('[data-tinta]').forEach((el) => gsap.fromTo(SplitText.create(el, { type: 'words' }).words, { opacity: 0.18 },
        { opacity: 1, ease: 'none', stagger: 0.08, scrollTrigger: { trigger: el, start: 'top 82%', end: 'bottom 55%', scrub: true } }));
}

export async function mulai() {
    await gulirHalus();
    const pasang = (pemilih, fn) => $$(pemilih).forEach((el) => fn(el));
    pasang('[data-hero]', hero);
    pasang('[data-langkah]', langkah);
    pasang('[data-bedah]', bedah);
    pasang('[data-rak]', rak);
    kecil();
    pasang('[data-huruf]', huruf);
    await document.fonts?.ready;
    teks();
    ScrollTrigger.sort();
    ScrollTrigger.refresh();
    // halaman dibuka dengan jangkar (mis. /kursus#basic-novice): tinggi halaman baru benar setelah semua terpasang
    const tujuan = location.hash.length > 1 && document.getElementById(decodeURIComponent(location.hash.slice(1)));
    if (tujuan) (lenis ? lenis.scrollTo(tujuan, { offset: -104, immediate: true }) : tujuan.scrollIntoView());
}
