// Level kursus sebagai jalur naik (DESIGN.md bagian 4): memilih anak tangga membuka panel detail.
// Pola tab ARIA: panah kiri/kanan, Home, End; hanya tab aktif yang masuk urutan Tab.
import { useId, useRef, useState } from 'react';

export default function JalurKursus({ kursus = [], label = {} }) {
    const [aktif, setAktif] = useState(0);
    const tombol = useRef([]);
    const id = useId();
    if (!kursus.length) return null;

    const pilih = (i) => {
        const n = (i + kursus.length) % kursus.length;
        setAktif(n);
        tombol.current[n]?.focus();
    };
    const tekan = (e) => {
        const peta = { ArrowRight: aktif + 1, ArrowDown: aktif + 1, ArrowLeft: aktif - 1, ArrowUp: aktif - 1, Home: 0, End: kursus.length - 1 };
        if (e.key in peta) { e.preventDefault(); pilih(peta[e.key]); }
    };
    const k = kursus[aktif];

    return (
        <div className="mt-12">
            <div role="tablist" aria-label={label.pilih} onKeyDown={tekan}
                 className="grid gap-3 grid-cols-2 lg:grid-flow-col lg:auto-cols-fr lg:items-end">
                {kursus.map((item, i) => (
                    <button key={item.slug} type="button" role="tab" id={`${id}-tab-${i}`}
                        ref={(el) => { tombol.current[i] = el; }}
                        aria-selected={i === aktif} aria-controls={`${id}-panel`} tabIndex={i === aktif ? 0 : -1}
                        onClick={() => setAktif(i)}
                        style={{ '--naik': i, animationDelay: `${i * 90}ms` }}
                        className={`anak-tangga text-left rounded-kartu p-4 lg:p-5 border-2 transition-colors lg:[margin-bottom:calc(var(--naik)*2rem)]
                            ${i === aktif ? 'bg-kuning border-malam text-malam shadow-stiker' : 'bg-krem border-krem text-malam hover:border-kuning'}`}>
                        <span className="block text-sm font-semibold text-redup">{i + 1}</span>
                        <span className="block font-judul font-semibold text-xl lg:text-2xl">{item.nama}</span>
                        {item.usia && <span className="block mt-1 text-sm text-redup">{label.usia}: {item.usia}</span>}
                    </button>
                ))}
            </div>
            <div className="garis-sirkuit mt-6 hidden lg:block" aria-hidden="true" />

            <div role="tabpanel" id={`${id}-panel`} aria-labelledby={`${id}-tab-${aktif}`} tabIndex={0}
                 className="mt-8 rounded-kartu bg-krem text-malam overflow-hidden grid md:grid-cols-2">
                {k.gambar
                    ? <img src={k.gambar} alt={k.nama} className="gambar-memuat w-full h-full min-h-[220px] max-h-[380px] object-cover" loading="lazy" />
                    : null}
                <div className={`p-6 md:p-8 ${k.gambar ? '' : 'md:col-span-2'}`}>
                    <h3 className="font-judul font-bold text-2xl md:text-3xl">{k.nama}</h3>
                    {k.deskripsi && <p className="mt-3 text-tinta whitespace-pre-line">{k.deskripsi}</p>}
                    {k.poin?.length > 0 && (
                        <>
                            <h4 className="mt-5 font-semibold">{label.materi}</h4>
                            <ul className="mt-2 space-y-1.5">
                                {k.poin.map((p) => (
                                    <li key={p} className="flex gap-3"><span className="mt-2.5 w-2 h-2 rounded-full bg-sirkuit shrink-0" aria-hidden="true" />{p}</li>
                                ))}
                            </ul>
                        </>
                    )}
                    <a href={k.url} className="tombol-garis border-malam text-malam hover:bg-malam hover:text-white mt-6">{label.semua}</a>
                </div>
            </div>
        </div>
    );
}
