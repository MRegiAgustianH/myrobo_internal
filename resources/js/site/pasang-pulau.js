// "Pulau" React: komponen interaktif dipasang di atas HTML yang sudah lengkap dari server.
// Dimuat saat elemennya mendekati layar. Kalau gagal, HTML cadangan dibiarkan apa adanya.

function bacaProps(el) {
    try {
        return el.dataset.props ? JSON.parse(el.dataset.props) : {};
    } catch {
        return {};
    }
}

async function pasang(el, muat) {
    try {
        const [{ createRoot }, { createElement }, modul] = await Promise.all([
            import('react-dom/client'),
            import('react'),
            muat(),
        ]);
        const Komponen = modul.default;
        const cadangan = el.innerHTML;
        const props = { ...bacaProps(el), cadangan };
        createRoot(el, {
            onUncaughtError: (galat) => {
                console.warn('[pulau] gagal dirender, kembali ke HTML cadangan:', galat);
                el.innerHTML = cadangan;
            },
        }).render(createElement(Komponen, props));
        el.dataset.pulauSiap = '1';
    } catch (galat) {
        console.warn('[pulau] gagal dimuat, HTML cadangan tetap dipakai:', galat);
    }
}

export function pasangPulau(nama, muat, { segera = false } = {}) {
    const elemen = [...document.querySelectorAll(`[data-pulau="${nama}"]`)];
    if (!elemen.length) return;

    if (segera || !('IntersectionObserver' in window)) {
        elemen.forEach((el) => pasang(el, muat));
        return;
    }

    const pengamat = new IntersectionObserver((entri) => {
        entri.forEach(({ isIntersecting, target }) => {
            if (!isIntersecting) return;
            pengamat.unobserve(target);
            pasang(target, muat);
        });
    }, { rootMargin: '200px' });
    elemen.forEach((el) => pengamat.observe(el));
}
