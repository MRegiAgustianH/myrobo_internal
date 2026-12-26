// Kanvas three.js untuk maskot: kursor diikuti, hero digulir membuat maskot berputar dan mengecil.
// Render berhenti (frameloop "demand") saat hero tidak terlihat atau tidak ada interaksi selama 4 detik.
import { useEffect, useRef, useState } from 'react';
import { Canvas } from '@react-three/fiber';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Maskot from './Maskot.jsx';

gsap.registerPlugin(ScrollTrigger);

const DIAM_MS = 4000;

export default function Panggung({ gerak, onGagal, label }) {
    const wadah = useRef();
    const arah = useRef({ x: 0, y: 0 });
    const gulir = useRef(0);
    const [aktif, setAktif] = useState(true);
    const terlihat = useRef(true);
    const pewaktu = useRef();

    useEffect(() => {
        const bangun = () => {
            if (!terlihat.current) return;
            setAktif(true);
            clearTimeout(pewaktu.current);
            pewaktu.current = setTimeout(() => setAktif(false), DIAM_MS);
        };
        const gerakKursor = (e) => {
            // arah dihitung dari letak maskot, bukan tengah layar, karena maskot berdiri di bagian bawah hero
            const k = wadah.current.getBoundingClientRect();
            const batas = gsap.utils.clamp(-1, 1);
            arah.current = {
                x: batas((e.clientX - k.left - k.width / 2) / (window.innerWidth / 2)),
                y: batas((e.clientY - k.top - k.height * 0.4) / (window.innerHeight / 2)),
            };
            bangun();
        };

        const pemicu = ScrollTrigger.create({
            trigger: wadah.current.closest('section') ?? wadah.current,
            start: 'top top',
            end: 'bottom top',
            onUpdate: (st) => { gulir.current = st.progress; bangun(); },
        });

        const pengamat = new IntersectionObserver(([e]) => {
            terlihat.current = e.isIntersecting;
            if (e.isIntersecting) bangun(); else setAktif(false);
        });
        pengamat.observe(wadah.current);

        window.addEventListener('pointermove', gerakKursor, { passive: true });
        bangun();
        return () => {
            window.removeEventListener('pointermove', gerakKursor);
            pemicu.kill();
            pengamat.disconnect();
            clearTimeout(pewaktu.current);
        };
    }, []);

    return (
        <div ref={wadah} className="absolute inset-0" role="img" aria-label={label}>
            <Canvas
                frameloop={aktif && gerak ? 'always' : 'demand'}
                flat
                dpr={[1, 1.5]}
                camera={{ position: [0, 0, 5.2], fov: 38 }}
                gl={{ antialias: true, alpha: true, powerPreference: 'low-power' }}
                onCreated={({ gl }) => {
                    gl.domElement.addEventListener('webglcontextlost', (e) => { e.preventDefault(); onGagal(); });
                }}
            >
                {/* gaya kartun: cahaya merata + satu lampu utama dari kiri atas seperti di logo */}
                <ambientLight intensity={1.6} />
                <directionalLight position={[-3, 4, 5]} intensity={2} />
                <Maskot arah={arah} gulir={gulir} gerak={gerak} aktif={aktif && gerak} />
            </Canvas>
        </div>
    );
}
