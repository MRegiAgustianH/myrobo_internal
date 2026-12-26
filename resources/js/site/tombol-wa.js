// Tombol WhatsApp melayang (HP) disembunyikan saat nama merek di ujung footer terlihat, supaya tidak menutupinya.
export function pasangTombolWa() {
    const tombol = document.querySelector('[data-wa-melayang]');
    const merek = document.querySelector('[data-merek]');
    if (!tombol || !merek || !('IntersectionObserver' in window)) return;
    new IntersectionObserver(([e]) => tombol.classList.toggle('invisible', e.isIntersecting)).observe(merek);
}
