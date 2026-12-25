// Galeri foto kompetisi dengan lightbox: Escape menutup, panah kiri/kanan berpindah foto,
// fokus terkunci di dalam dialog dan kembali ke foto yang dibuka saat ditutup.
import { useEffect, useRef, useState } from 'react';

export default function Galeri({ foto = [], label = {} }) {
    const [buka, setBuka] = useState(null);
    const asal = useRef(null);
    const dialog = useRef(null);
    const tutupBtn = useRef(null);

    useEffect(() => {
        if (buka === null) return;
        tutupBtn.current?.focus();
        document.body.classList.add('overflow-hidden');
        const tekan = (e) => {
            if (e.key === 'Escape') setBuka(null);
            if (e.key === 'ArrowRight') setBuka((i) => (i + 1) % foto.length);
            if (e.key === 'ArrowLeft') setBuka((i) => (i - 1 + foto.length) % foto.length);
            if (e.key === 'Tab') {
                const fokus = [...dialog.current.querySelectorAll('button')];
                const awal = fokus[0], akhir = fokus[fokus.length - 1];
                if (e.shiftKey && document.activeElement === awal) { e.preventDefault(); akhir.focus(); }
                else if (!e.shiftKey && document.activeElement === akhir) { e.preventDefault(); awal.focus(); }
            }
        };
        document.addEventListener('keydown', tekan);
        return () => {
            document.removeEventListener('keydown', tekan);
            document.body.classList.remove('overflow-hidden');
            asal.current?.focus();
        };
    }, [buka, foto.length]);

    const teksLabel = (kunci, n) => (label[kunci] ?? '').replace(':n', n);

    return (
        <>
            {foto.map((f, i) => (
                <li key={f.src}>
                    <button type="button" className="block w-full rounded-tombol overflow-hidden"
                        aria-label={teksLabel('buka', i + 1)}
                        onClick={(e) => { asal.current = e.currentTarget; setBuka(i); }}>
                        <img src={f.src} alt={f.alt ?? ''} className="w-full aspect-square object-cover" loading="lazy" />
                    </button>
                </li>
            ))}
            {buka !== null && (
                <li className="list-none">
                    <div ref={dialog} role="dialog" aria-modal="true" aria-label={foto[buka].alt}
                         className="fixed inset-0 z-[70] bg-malam/95 flex flex-col" onClick={(e) => { if (e.target === e.currentTarget) setBuka(null); }}>
                        <div className="flex justify-between items-center p-4 text-krem">
                            <span aria-live="polite">{buka + 1} / {foto.length}</span>
                            <button ref={tutupBtn} type="button" onClick={() => setBuka(null)}
                                className="tombol-garis border-krem text-krem hover:bg-krem hover:text-malam">{label.tutup}</button>
                        </div>
                        <div className="flex-1 flex items-center justify-center gap-2 px-2 pb-6 min-h-0">
                            {foto.length > 1 && (
                                <button type="button" onClick={() => setBuka((buka - 1 + foto.length) % foto.length)} aria-label={label.sebelum}
                                    className="shrink-0 w-12 h-12 rounded-full bg-krem text-malam text-2xl font-bold">‹</button>
                            )}
                            <img src={foto[buka].src} alt={foto[buka].alt ?? ''} className="max-h-full max-w-full object-contain rounded-tombol" />
                            {foto.length > 1 && (
                                <button type="button" onClick={() => setBuka((buka + 1) % foto.length)} aria-label={label.sesudah}
                                    className="shrink-0 w-12 h-12 rounded-full bg-krem text-malam text-2xl font-bold">›</button>
                            )}
                        </div>
                    </div>
                </li>
            )}
        </>
    );
}
