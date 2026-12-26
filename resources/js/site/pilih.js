// "Belajar apa saja": tombol materi menyalakan jalurnya di papan sirkuit (atau menampilkan fotonya).
// Papan hanya ilustrasi; nama dan keterangan materi sudah lengkap di tombolnya.
export function pasangPilih() {
    document.querySelectorAll('[data-pilih]').forEach((wadah) => {
        const tombol = [...wadah.querySelectorAll('.pilih__tombol')];
        const simpul = [...wadah.querySelectorAll('[data-simpul]')];
        tombol.forEach((t, i) => t.addEventListener('click', () => {
            tombol.forEach((x, j) => x.setAttribute('aria-pressed', String(i === j)));
            simpul.forEach((s) => s.classList.toggle('nyala', Number(s.dataset.simpul) === i));
        }));
    });
}
