// Pulau hero: maskot 3D di layar lebar yang mampu; gambar maskot (HTML cadangan dari server) di tempat lain.
// Teks hero selalu HTML dari server, pulau ini hanya mengganti area gambar maskot.
import { Component, Suspense, lazy, useState } from 'react';
import { bolehWebGL, gerakMinimal } from '../kemampuan.js';

const Panggung = lazy(() => import('./hero/Panggung.jsx'));

class PenjagaGalat extends Component {
    state = { galat: false };
    static getDerivedStateFromError() { return { galat: true }; }
    componentDidCatch(galat) { console.warn('[hero] maskot 3D gagal, memakai gambar:', galat); }
    render() { return this.state.galat ? this.props.cadangan : this.props.children; }
}

export default function Hero({ cadangan }) {
    const [pakai3D, setPakai3D] = useState(() => bolehWebGL());
    const gambar = (
        <div className={`w-full h-full ${gerakMinimal() ? '' : 'maskot-melayang'}`} dangerouslySetInnerHTML={{ __html: cadangan }} />
    );

    if (!pakai3D) return gambar;

    const label = document.documentElement.lang === 'en' ? 'MyRobo robot mascot' : 'Maskot robot MyRobo';
    return (
        <PenjagaGalat cadangan={gambar}>
            <Suspense fallback={gambar}>
                <Panggung gerak={!gerakMinimal()} onGagal={() => setPakai3D(false)} label={label} />
            </Suspense>
        </PenjagaGalat>
    );
}
