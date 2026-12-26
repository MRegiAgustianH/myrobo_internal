// Gerak saat digulir. Kelas .motion (layout.blade.php) menyiapkan keadaan awalnya; kalau GSAP gagal dimuat
// atau terlalu lama, kelas itu dicabut dan halaman tampil lengkap tanpa gerak.
export async function pasangGerak() {
    const akar = document.documentElement;
    if (!akar.classList.contains('motion')) return;
    try {
        const { mulai } = await import('./koreografi.js');
        clearTimeout(window.batalGerak);
        if (akar.classList.contains('motion')) await mulai();
    } catch (galat) {
        console.warn('[gerak] gagal, halaman tampil tanpa gerak:', galat);
        clearTimeout(window.batalGerak);
        akar.classList.remove('motion');
    }
}
