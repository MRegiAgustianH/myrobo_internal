// Peta lokasi: Leaflet + OpenStreetMap (tanpa kunci API), dimuat saat bagian lokasi mendekati layar.
// Daftar lokasi di sebelah peta selalu ada dari server, jadi peta yang gagal tidak menghilangkan informasi.

const teks = (id, en) => (document.documentElement.lang === 'en' ? en : id);

function pesan(el, isi) {
    el.innerHTML = '';
    const p = document.createElement('p');
    p.className = 'h-full min-h-[320px] flex items-center justify-center p-6 text-center text-redup';
    p.textContent = isi;
    el.appendChild(p);
}

async function pasang(el) {
    let data;
    try { data = JSON.parse(el.dataset.props || '{}'); } catch { data = {}; }
    const titik = data.titik ?? [];
    if (!titik.length) return;

    pesan(el, teks('Memuat peta...', 'Loading map...'));
    try {
        const [{ default: L }] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]);
        el.innerHTML = '';
        const peta = L.map(el, { scrollWheelZoom: false, attributionControl: true });
        const ubin = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        }).addTo(peta);

        let gagalUbin = 0;
        ubin.on('tileerror', () => {
            gagalUbin += 1;
            if (gagalUbin === 6) pesan(el, teks('Peta tidak dapat dimuat. Lihat daftar lokasi di samping.', 'The map could not be loaded. See the list of locations.'));
        });

        // penanda dibuat dengan HTML (warna merek), tanpa file gambar marker bawaan Leaflet
        const ikon = L.divIcon({
            className: '',
            html: '<span class="block w-6 h-6 rounded-full bg-kuning border-[3px] border-malam shadow-stiker"></span>',
            iconSize: [24, 24],
            iconAnchor: [12, 12],
            popupAnchor: [0, -14],
        });

        const batas = [];
        titik.forEach((t) => {
            const isi = document.createElement('div');
            const judul = document.createElement('strong');
            judul.textContent = t.nama;
            isi.appendChild(judul);
            if (t.alamat) {
                const alamat = document.createElement('div');
                alamat.textContent = t.alamat;
                isi.appendChild(alamat);
            }
            if (t.maps) {
                const a = document.createElement('a');
                a.href = t.maps; a.target = '_blank'; a.rel = 'noopener';
                a.textContent = data.labelMaps ?? 'Google Maps';
                isi.appendChild(a);
            }
            L.marker([t.lat, t.lng], { icon: ikon, title: t.nama, keyboard: true }).addTo(peta).bindPopup(isi);
            batas.push([t.lat, t.lng]);
        });

        if (batas.length === 1) peta.setView(batas[0], 15);
        else peta.fitBounds(batas, { padding: [40, 40] });
    } catch (galat) {
        console.warn('[peta] gagal dimuat:', galat);
        pesan(el, teks('Peta tidak dapat dimuat. Lihat daftar lokasi di samping.', 'The map could not be loaded. See the list of locations.'));
    }
}

export function pasangPeta() {
    const semua = document.querySelectorAll('[data-pulau="peta"]');
    if (!semua.length) return;
    const pengamat = new IntersectionObserver((entri) => {
        entri.forEach(({ isIntersecting, target }) => {
            if (!isIntersecting) return;
            pengamat.unobserve(target);
            pasang(target);
        });
    }, { rootMargin: '300px' });
    semua.forEach((el) => pengamat.observe(el));
}
