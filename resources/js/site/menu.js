// Menu HP: buka/tutup dengan tombol, tutup dengan Escape atau saat tautan dipilih.
const tombol = document.querySelector('[data-menu-tombol]');
const panel = document.getElementById('menu-hp');

if (tombol && panel) {
    const atur = (buka) => {
        tombol.setAttribute('aria-expanded', String(buka));
        panel.hidden = !buka;
        document.body.classList.toggle('overflow-hidden', buka);
    };
    tombol.addEventListener('click', () => atur(tombol.getAttribute('aria-expanded') !== 'true'));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && tombol.getAttribute('aria-expanded') === 'true') {
            atur(false);
            tombol.focus();
        }
    });
    panel.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => atur(false)));
}
