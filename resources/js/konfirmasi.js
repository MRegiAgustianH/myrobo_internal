/**
 * Dialog konfirmasi bergaya aplikasi, pengganti confirm() bawaan browser
 * (yang menampilkan "127.0.0.1:8000 says" / "officialmyrobo.com says").
 *
 * 1) Form: tambahkan atribut, tidak perlu JavaScript.
 *      <form method="POST" data-konfirmasi="Hapus absensi ini?"
 *            data-konfirmasi-judul="Hapus absensi?"          (opsional)
 *            data-konfirmasi-tombol="Ya, hapus"              (opsional)
 *            data-konfirmasi-jenis="bahaya|peringatan|setuju"> (opsional, bawaan: bahaya)
 *
 * 2) JavaScript:
 *      if (await mintaKonfirmasi({ judul, teks, tombol, jenis })) { ... }
 */
import Swal from 'sweetalert2';

const JENIS = {
    bahaya:     { ikon: 'warning',  warnaIkon: '#dc2626', tombol: 'bg-red-600 hover:bg-red-700',     teksTombol: 'Ya, hapus' },
    peringatan: { ikon: 'warning',  warnaIkon: '#d97706', tombol: 'bg-amber-600 hover:bg-amber-700', teksTombol: 'Ya, lanjutkan' },
    setuju:     { ikon: 'question', warnaIkon: '#16a34a', tombol: 'bg-green-600 hover:bg-green-700', teksTombol: 'Ya, setujui' },
};

const esc = (teks) => String(teks ?? '').replace(/[&<>"']/g, (c) => (
    { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
));

export async function mintaKonfirmasi({ judul = 'Lanjutkan?', teks = '', tombol, jenis = 'bahaya' } = {}) {
    const gaya = JENIS[jenis] ?? JENIS.bahaya;

    const hasil = await Swal.fire({
        title: `<span class="text-lg font-semibold text-gray-900">${esc(judul)}</span>`,
        html: teks ? `<p class="text-sm text-gray-600">${esc(teks)}</p>` : '',
        icon: gaya.ikon,
        iconColor: gaya.warnaIkon,
        showCancelButton: true,
        reverseButtons: true,
        focusCancel: true,          // Enter tidak langsung menjalankan aksi berbahaya
        buttonsStyling: false,
        confirmButtonText: esc(tombol ?? gaya.teksTombol),
        cancelButtonText: 'Batal',
        customClass: {
            popup: 'rounded-xl',
            actions: '!gap-2',
            confirmButton: `px-4 py-2 rounded-lg text-sm font-medium text-white ${gaya.tombol}`,
            cancelButton: 'px-4 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-sm text-gray-700',
        },
    });

    return hasil.isConfirmed;
}

window.mintaKonfirmasi = mintaKonfirmasi;

// Form dengan data-konfirmasi: tahan pengiriman sampai pengguna menyetujui
document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.konfirmasi) return;

    event.preventDefault();

    const setuju = await mintaKonfirmasi({
        judul: form.dataset.konfirmasiJudul ?? form.dataset.konfirmasi,
        teks: form.dataset.konfirmasiJudul ? form.dataset.konfirmasi : '',
        tombol: form.dataset.konfirmasiTombol,
        jenis: form.dataset.konfirmasiJenis ?? 'bahaya',
    });

    // form.submit() tidak memicu event submit lagi, jadi tidak berulang
    if (setuju) form.submit();
}, true);
