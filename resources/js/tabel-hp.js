/** Tabel berkelas "tabel-hp" menjadi kartu di HP (lihat app.css). Nama kolom disalin ke tiap sel sebagai label. */
document.querySelectorAll('table.tabel-hp').forEach((tabel) => {
    const judul = [...(tabel.tHead?.rows[0]?.cells ?? [])].map((th) => th.textContent.trim());
    [...tabel.tBodies].flatMap((t) => [...t.rows]).forEach((baris) => {
        [...baris.cells].forEach((sel, i) => {
            if (sel.colSpan === 1) sel.dataset.label = judul[i] ?? '';
        });
    });
});
