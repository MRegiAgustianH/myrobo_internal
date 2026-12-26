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

// Navbar menyingkir saat digulir turun dan kembali saat digulir naik.
const navbar = document.querySelector('.navbar-mengambang');
if (navbar) {
    let terakhir = window.scrollY;
    let menunggu = false;
    window.addEventListener('scroll', () => {
        if (menunggu) return;
        menunggu = true;
        requestAnimationFrame(() => {
            menunggu = false;
            const y = window.scrollY;
            if (Math.abs(y - terakhir) < 4) return;
            navbar.classList.toggle('tersembunyi', y > terakhir && y > 120 && tombol?.getAttribute('aria-expanded') !== 'true');
            terakhir = y;
        });
    }, { passive: true });
}

// Latar krem meluncur ke menu yang disorot, lalu kembali hilang.
const menu = document.querySelector('[data-menu-utama]');
const peluncur = menu?.querySelector('[data-peluncur]');
if (peluncur && window.matchMedia('(hover: hover)').matches) {
    menu.querySelectorAll('a').forEach((a) => a.addEventListener('pointerenter', () => {
        peluncur.style.transform = `translateX(${a.parentElement.offsetLeft}px)`;
        peluncur.style.width = `${a.offsetWidth}px`;
        peluncur.style.opacity = '1';
    }));
    menu.addEventListener('pointerleave', () => { peluncur.style.opacity = '0'; });
}
