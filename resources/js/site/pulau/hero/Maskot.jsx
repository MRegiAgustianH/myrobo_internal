// Maskot MyRobo dalam 3D bergaya kartun, mengikuti logo dan banner resmi (DESIGN.md, motif 3):
// bayangan bertingkat tegas dan garis tepi hitam seperti gambar aslinya, bukan plastik realistis.
// Kepala abu-abu: atas kubah halus, bawah bersegi seperti dagu, panel trapesium di dahi, telinga bundar, dua antena hitam berujung bola,
// mata oranye bercincin hitam, badan bersegi yang makin kebiruan ke bawah, dan kaki pendek.
// Tanpa mulut (permintaan pemilik). Tanpa tekstur gambar atau model eksternal.
import { useEffect, useMemo, useRef } from 'react';
import { useFrame, useThree } from '@react-three/fiber';
import * as THREE from 'three';
import { mergeVertices } from 'three/examples/jsm/utils/BufferGeometryUtils.js';

const WARNA = {
    kepala: '#B4B9BE',
    panel: '#9AA1A8',
    telinga: '#8E959C',
    hitam: '#17181C',
    oranye: '#FB873E',
    kaki: '#5B6774',
    sambungan: '#3E4852',
};

// Kepala seperti di logo: bagian bawah dan tengah bersegi (penampang segi delapan, dagu bersudut),
// bagian atas melengkung halus menjadi kubah tanpa sudut. Permukaan dibangun lapis demi lapis:
// tiap lapis penampangnya berangsur dari segi delapan ke bentuk membulat, lalu dikecilkan menurut profil tinggi.
// KA/KB/KC = setengah lebar/tinggi/tebal kepala.
const KA = 0.7;
const KB = 0.78;
const KC = 0.62;
const ALAS_KEPALA = [[-0.44, -KC], [0.44, -KC], [KA, -0.3], [KA, 0.3], [0.44, KC], [-0.44, KC], [-KA, 0.3], [-KA, -0.3]];
const BAGI_SISI = 6;             // titik per sisi segi delapan (bagian atas perlu titik rapat agar lengkungnya halus)
const LAPIS = 48;
const Y_WAJAH = -0.08;           // mata dan telinga sedikit di bawah tengah kepala, seperti di logo
const DAGU = 0.18;               // bagian bawah yang menyempit miring seperti dagu
const MULAI_KUBAH = 0.62;        // di atas tinggi ini kepala mengecil menjadi kubah

// Skala lebar per tinggi (0 = dasar, 1 = puncak): dagu miring, sisi tegak, kubah halus menutup di puncak.
function lebarKepala(f) {
    if (f < DAGU) return 0.8 + (f / DAGU) * 0.2;
    if (f < MULAI_KUBAH) return 1;
    const t = Math.min((f - MULAI_KUBAH) / (1 - MULAI_KUBAH), 1);
    return (1 - t ** 2.2) ** (1 / 2.2);
}

// Seberapa membulat penampang pada tinggi f: 0 = segi delapan bersudut, 1 = bulat halus.
function bulatKepala(f) {
    return THREE.MathUtils.smoothstep(f, 0.52, 0.82);
}

// Jarak dari sumbu ke tepi penampang membulat (superelips) pada sudut a.
function jariBulat(a) {
    const m = 2.4;
    return 1 / ((Math.abs(Math.cos(a)) / KA) ** m + (Math.abs(Math.sin(a)) / KC) ** m) ** (1 / m);
}

// Titik permukaan kepala. u = posisi keliling 0..8 (nomor sisi segi delapan + pecahan), f = tinggi 0..1.
function titikKepala(u, f, keluar = new THREE.Vector3()) {
    const i = Math.floor(u) % 8;
    const s = u - Math.floor(u);
    const [x0, z0] = ALAS_KEPALA[i];
    const [x1, z1] = ALAS_KEPALA[(i + 1) % 8];
    const ox = x0 + (x1 - x0) * s;
    const oz = z0 + (z1 - z0) * s;
    const a = Math.atan2(oz, ox);
    const r = jariBulat(a);
    const b = bulatKepala(f);
    const k = lebarKepala(f);
    return keluar.set(
        (ox + (Math.cos(a) * r - ox) * b) * k,
        -KB + f * KB * 2,
        (oz + (Math.sin(a) * r - oz) * b) * k,
    );
}

function useKepala() {
    return useMemo(() => {
        const posisi = [];
        const indeks = [];
        const titik = new THREE.Vector3();
        const perSisi = BAGI_SISI + 1;
        // tiap sisi punya titik sendiri di sudut supaya sudut bawah tegas; di kubah normalnya dihaluskan di bawah
        for (let l = 0; l <= LAPIS; l++) {
            const f = l / LAPIS;
            for (let i = 0; i < 8; i++) {
                for (let j = 0; j <= BAGI_SISI; j++) {
                    titikKepala(i + j / BAGI_SISI, f, titik);
                    posisi.push(titik.x, titik.y, titik.z);
                }
            }
        }
        const perLapis = 8 * perSisi;
        for (let l = 0; l < LAPIS; l++) {
            for (let i = 0; i < 8; i++) {
                for (let j = 0; j < BAGI_SISI; j++) {
                    const a = l * perLapis + i * perSisi + j;
                    const b = a + perLapis;
                    indeks.push(a, b, a + 1, a + 1, b, b + 1);
                }
            }
        }
        // tutup dasar (tertutup badan, tetapi membuat bentuk tertutup untuk garis tepi)
        const pusat = posisi.length / 3;
        posisi.push(0, -KB, 0);
        for (let i = 0; i < 8; i++) {
            for (let j = 0; j < BAGI_SISI; j++) {
                const a = i * perSisi + j;
                indeks.push(pusat, a + 1, a);
            }
        }
        const g = new THREE.BufferGeometry();
        g.setAttribute('position', new THREE.Float32BufferAttribute(posisi, 3));
        g.setIndex(indeks);
        g.computeVertexNormals();

        // Normal sudut: bawah tetap tegas (normal per sisi), makin ke atas berangsur dihaluskan
        // dengan rata-rata semua sisi yang bertemu di titik itu, sehingga kubah tidak menampakkan siku.
        const p = g.attributes.position;
        const n = g.attributes.normal;
        const kunci = (k) => `${p.getX(k).toFixed(4)},${p.getY(k).toFixed(4)},${p.getZ(k).toFixed(4)}`;
        const jumlah = new Map();
        for (let k = 0; k < pusat; k++) {
            const key = kunci(k);
            const v = jumlah.get(key) ?? new THREE.Vector3();
            v.add(new THREE.Vector3(n.getX(k), n.getY(k), n.getZ(k)));
            jumlah.set(key, v);
        }
        const halus = new THREE.Vector3();
        const asli = new THREE.Vector3();
        for (let k = 0; k < pusat; k++) {
            const f = Math.floor(k / perLapis) / LAPIS;
            const w = bulatKepala(f);
            if (w <= 0) continue;
            halus.copy(jumlah.get(kunci(k))).normalize();
            asli.set(n.getX(k), n.getY(k), n.getZ(k));
            asli.lerp(halus, w).normalize();
            n.setXYZ(k, asli.x, asli.y, asli.z);
        }
        return g;
    }, []);
}

// Panel trapesium di dahi: lempeng yang mengikuti lengkung kubah (sedikit terangkat), dengan garis tepi hitam.
function usePanelDahi() {
    return useMemo(() => {
        const naik = 0.022;
        const titikPanel = (s, v) => {
            // s = 0..1 dari kiri ke kanan, v = 0..1 dari bawah ke atas; makin atas makin sempit
            const lebar = 0.44 - 0.1 * v;          // lebar di sisi depan (satuan dunia sebelum kubah mengecil)
            const u = 4.5 + ((0.5 - s) * lebar) / 0.88;   // sisi depan = sisi ke-4, lebarnya 0,88
            const f = 0.66 + v * 0.24;
            const t = titikKepala(u, f);
            const du = titikKepala(u + 0.01, f).sub(titikKepala(u - 0.01, f));
            const df = titikKepala(u, f + 0.01).sub(titikKepala(u, f - 0.01));
            const normal = new THREE.Vector3().crossVectors(df, du).normalize();
            if (normal.z < 0) normal.negate();
            return t.addScaledVector(normal, naik);
        };
        const kolom = 12;
        const baris = 10;
        const posisi = [];
        const indeks = [];
        for (let b = 0; b <= baris; b++) {
            for (let k = 0; k <= kolom; k++) {
                const t = titikPanel(k / kolom, b / baris);
                posisi.push(t.x, t.y, t.z);
            }
        }
        for (let b = 0; b < baris; b++) {
            for (let k = 0; k < kolom; k++) {
                const a = b * (kolom + 1) + k;
                const c = a + kolom + 1;
                indeks.push(a, a + 1, c, a + 1, c + 1, c);
            }
        }
        const geometri = new THREE.BufferGeometry();
        geometri.setAttribute('position', new THREE.Float32BufferAttribute(posisi, 3));
        geometri.setIndex(indeks);
        geometri.computeVertexNormals();

        const keliling = [];
        for (let k = 0; k <= kolom; k++) keliling.push(titikPanel(k / kolom, 0));
        for (let b = 1; b <= baris; b++) keliling.push(titikPanel(1, b / baris));
        for (let k = kolom - 1; k >= 0; k--) keliling.push(titikPanel(k / kolom, 1));
        for (let b = baris - 1; b >= 1; b--) keliling.push(titikPanel(0, b / baris));
        const tepi = new THREE.TubeGeometry(new THREE.CatmullRomCurve3(keliling, true, 'catmullrom', 0.1), 120, 0.013, 6, true);
        return { geometri, tepi };
    }, []);
}
const TEBAL_GARIS = 0.022;       // garis tepi hitam, satuan dunia

// Tiga tingkat terang: bayangan, tengah, terang. Tepi antar tingkat tegas seperti gambar kartun.
let gradasiToon;
function ambilGradasi() {
    if (!gradasiToon) {
        gradasiToon = new THREE.DataTexture(new Uint8Array([70, 160, 255]), 3, 1, THREE.RedFormat);
        gradasiToon.minFilter = gradasiToon.magFilter = THREE.NearestFilter;
        gradasiToon.needsUpdate = true;
    }
    return gradasiToon;
}

// Garis tepi: salinan permukaan yang digelembungkan sepanjang normal dan hanya sisi belakangnya digambar.
let bahanGaris;
function ambilBahanGaris() {
    if (!bahanGaris) {
        bahanGaris = new THREE.MeshBasicMaterial({ color: WARNA.hitam, side: THREE.BackSide });
        bahanGaris.onBeforeCompile = (s) => {
            s.vertexShader = s.vertexShader.replace(
                '#include <begin_vertex>',
                `#include <begin_vertex>\ntransformed += normalize(normal) * ${TEBAL_GARIS.toFixed(4)};`,
            );
        };
    }
    return bahanGaris;
}

// Normal halus untuk garis tepi, supaya bentuk bersudut tidak retak di sudutnya.
function geometriGaris(g) {
    const salinan = new THREE.BufferGeometry();
    salinan.setAttribute('position', g.attributes.position.clone());
    if (g.index) salinan.setIndex(g.index.clone());
    const gabung = mergeVertices(salinan, 1e-4);
    gabung.computeVertexNormals();
    return gabung;
}

// Satu bagian maskot: permukaan toon + garis tepi.
function Bagian({ geometri, warna, warnaSimpul = false, garis = true, ...sifat }) {
    const tepi = useMemo(() => (garis ? geometriGaris(geometri) : null), [geometri, garis]);
    return (
        <group {...sifat}>
            <mesh geometry={geometri}>
                <meshToonMaterial color={warnaSimpul ? '#ffffff' : warna} vertexColors={warnaSimpul} gradientMap={ambilGradasi()} polygonOffset polygonOffsetFactor={1} polygonOffsetUnits={1} />
            </mesh>
            {tepi && <mesh geometry={tepi} material={ambilBahanGaris()} />}
        </group>
    );
}

function Mata({ x, refIris, cincin, iris, kilau }) {
    // menempel di wajah depan yang datar, sedikit menoleh keluar supaya tidak kaku
    return (
        <group position={[x, Y_WAJAH, KC - 0.012]} rotation={[0, Math.sign(x) * 0.08, 0]}>
            <mesh geometry={cincin}>
                <meshBasicMaterial color={WARNA.hitam} />
            </mesh>
            <group ref={refIris}>
                <mesh geometry={iris} position={[0, 0, 0.012]} scale={[1, 1, 0.45]}>
                    <meshToonMaterial color={WARNA.oranye} gradientMap={ambilGradasi()} />
                </mesh>
                {/* kilau putih seperti di logo: satu titik besar dan satu kecil */}
                <mesh geometry={kilau} position={[0.055, 0.06, 0.08]}>
                    <meshBasicMaterial color="#ffffff" />
                </mesh>
                <mesh geometry={kilau} position={[0.095, 0.015, 0.072]} scale={0.45}>
                    <meshBasicMaterial color="#ffffff" />
                </mesh>
            </group>
        </group>
    );
}

function Antena({ sisi, refAntena, bola }) {
    // batang hitam dari atas telinga, hampir tegak, ujungnya bola hitam (sudah hitam, tanpa garis tepi)
    const pangkal = new THREE.Vector3(sisi * (KA), Y_WAJAH + 0.19, 0);
    const ujung = new THREE.Vector3(sisi * 0.74, 1.08, 0.02);
    const tengah = pangkal.clone().add(ujung).multiplyScalar(0.5);
    const panjang = pangkal.distanceTo(ujung);
    const sudut = Math.atan2(ujung.x - pangkal.x, ujung.y - pangkal.y);
    return (
        <group ref={refAntena} position={[pangkal.x, pangkal.y, 0]}>
            <group position={[tengah.x - pangkal.x, tengah.y - pangkal.y, 0]} rotation={[0, 0, -sudut]}>
                <mesh>
                    <cylinderGeometry args={[0.024, 0.03, panjang, 12]} />
                    <meshBasicMaterial color={WARNA.hitam} />
                </mesh>
            </group>
            <mesh geometry={bola} position={[ujung.x - pangkal.x, ujung.y - pangkal.y, 0.02]}>
                <meshBasicMaterial color={WARNA.hitam} />
            </mesh>
        </group>
    );
}

// Bayangan lembut di bawah kaki supaya maskot terasa berdiri, bukan melayang.
function Bayangan() {
    const tekstur = useMemo(() => {
        const kanvas = document.createElement('canvas');
        kanvas.width = kanvas.height = 64;
        const k = kanvas.getContext('2d');
        const gradasi = k.createRadialGradient(32, 32, 0, 32, 32, 32);
        gradasi.addColorStop(0, 'rgba(3, 14, 40, 0.5)');
        gradasi.addColorStop(1, 'rgba(3, 14, 40, 0)');
        k.fillStyle = gradasi;
        k.fillRect(0, 0, 64, 64);
        return new THREE.CanvasTexture(kanvas);
    }, []);
    return (
        <mesh position={[0, -1.45, 0]} rotation={[-Math.PI / 2, 0, 0]} scale={[1.7, 0.7, 1]}>
            <planeGeometry args={[1, 1]} />
            <meshBasicMaterial map={tekstur} transparent depthWrite={false} />
        </mesh>
    );
}

// Badan bersegi seperti banner, dilihat dari atas: sisi depan lebar, dua sisi miring, sisi samping.
// Diekstrusi ke atas lalu dilebarkan/disempitkan per ketinggian: atas paling lebar (selebar kepala), bawah menyempit.
// Bagian atasnya tertutup kepala sehingga yang terlihat di bawah dagu kira-kira sepertiga tinggi kepala.
// Warnanya makin kebiruan ke bawah seperti di banner.
const ALAS_BADAN = [[-0.3, -0.44], [0.3, -0.44], [0.7, -0.16], [0.7, 0.16], [0.3, 0.44], [-0.3, 0.44], [-0.7, 0.16], [-0.7, -0.16]];
const TINGGI_BADAN = 0.56;
// titik patah tepat di batas langkah ekstrusi (kelipatan 0,25) supaya sisi yang lurus tidak bergaris
const LEBAR_PER_TINGGI = [[0, 0.8], [0.75, 1], [1, 0.9]];
const WARNA_BADAN_ATAS = new THREE.Color('#B0B4B9');
const WARNA_BADAN_BAWAH = new THREE.Color('#7C93A6');

function useBadan() {
    return useMemo(() => {
        const bentuk = new THREE.Shape(ALAS_BADAN.map(([x, z]) => new THREE.Vector2(x, z)));
        const g = new THREE.ExtrudeGeometry(bentuk, {
            depth: TINGGI_BADAN, steps: 4, bevelEnabled: true, bevelThickness: 0.02, bevelSize: 0.02, bevelSegments: 2,
        });
        g.rotateX(-Math.PI / 2);   // ekstrusi jadi ke atas; titik alas z depan (-) menjadi z depan (+)
        const p = g.attributes.position;
        const warna = new Float32Array(p.count * 3);
        const c = new THREE.Color();
        for (let i = 0; i < p.count; i++) {
            const f = THREE.MathUtils.clamp(p.getY(i) / TINGGI_BADAN, 0, 1);
            let k = 1;
            for (let j = 0; j < LEBAR_PER_TINGGI.length - 1; j++) {
                const [f0, k0] = LEBAR_PER_TINGGI[j];
                const [f1, k1] = LEBAR_PER_TINGGI[j + 1];
                if (f >= f0 && f <= f1) { k = k0 + ((f - f0) / (f1 - f0)) * (k1 - k0); break; }
            }
            p.setX(i, p.getX(i) * k);
            p.setZ(i, p.getZ(i) * k);
            c.copy(WARNA_BADAN_BAWAH).lerp(WARNA_BADAN_ATAS, f);
            warna.set([c.r, c.g, c.b], i * 3);
        }
        g.setAttribute('color', new THREE.BufferAttribute(warna, 3));
        g.computeVertexNormals();
        return g;
    }, []);
}

const KEDIP_JEDA = 4.2;     // detik antar kedipan
const KEDIP_LAMA = 0.16;

/**
 * @param {{ arah: React.MutableRefObject<{x:number,y:number}>, gulir: React.MutableRefObject<number>, gerak: boolean, aktif: boolean }} props
 *  arah  : posisi kursor ternormalisasi (-1..1), diikuti kepala dan mata
 *  gulir : 0..1 seberapa jauh hero sudah digulir, maskot berputar dan mengecil
 *  gerak : false = pose diam (reduced-motion)
 *  aktif : false = render berhenti; mata dibuka penuh dulu supaya tidak membeku setengah berkedip
 */
export default function Maskot({ arah, gulir, gerak, aktif = true }) {
    const grup = useRef();
    const kepala = useRef();
    const antenaKiri = useRef();
    const antenaKanan = useRef();
    const irisKiri = useRef();
    const irisKanan = useRef();
    const { invalidate } = useThree();

    const g = useMemo(() => {
        const telinga = new THREE.CylinderGeometry(0.21, 0.21, 0.15, 40);
        return {
            telinga,
            kaki: new THREE.SphereGeometry(0.22, 32, 20),
            cincin: new THREE.TorusGeometry(0.18, 0.055, 16, 48),
            iris: new THREE.SphereGeometry(0.158, 32, 24),
            kilau: new THREE.SphereGeometry(0.032, 12, 8),
            bolaAntena: new THREE.SphereGeometry(0.075, 20, 14),
        };
    }, []);
    const kepalaGeo = useKepala();
    const panel = usePanelDahi();
    const sambunganKepala = useMemo(() => new THREE.EdgesGeometry(kepalaGeo, 25), [kepalaGeo]);
    const badan = useBadan();
    // garis sambungan antar sisi badan, seperti garis panel di gambar banner
    const sambungan = useMemo(() => new THREE.EdgesGeometry(badan, 25), [badan]);

    useEffect(() => {
        if (aktif) return;
        irisKiri.current?.scale.set(1, 1, 1);
        irisKanan.current?.scale.set(1, 1, 1);
        invalidate();
    }, [aktif, invalidate]);

    useFrame(({ clock }, delta) => {
        if (!grup.current) return;
        const t = clock.elapsedTime;
        const lerp = 1 - Math.pow(0.001, delta);   // pelunakan yang sama di 60 maupun 120 fps
        const target = gerak ? arah.current : { x: 0, y: 0 };

        kepala.current.rotation.y += (target.x * 0.45 - kepala.current.rotation.y) * lerp;
        kepala.current.rotation.x += (-target.y * 0.25 - kepala.current.rotation.x) * lerp;

        const gl = gerak ? gulir.current : 0;
        grup.current.rotation.y += (target.x * 0.15 + gl * 0.9 - grup.current.rotation.y) * lerp;
        const skala = 1 - gl * 0.25;
        grup.current.scale.setScalar(grup.current.scale.x + (skala - grup.current.scale.x) * lerp);

        if (gerak) {
            antenaKiri.current.rotation.z = Math.sin(t * 2.1) * 0.05;
            antenaKanan.current.rotation.z = Math.sin(t * 2.1 + 1.3) * 0.05;
            const fase = t % KEDIP_JEDA;
            const buka = fase < KEDIP_LAMA ? 1 - Math.sin((fase / KEDIP_LAMA) * Math.PI) * 0.9 : 1;
            irisKiri.current.scale.y = buka;
            irisKanan.current.scale.y = buka;
        }
    });

    // atas badan sedikit tertutup dasar kepala; yang terlihat kira-kira sepertiga tinggi kepala
    const yBadan = -0.73 - TINGGI_BADAN;

    return (
        <group ref={grup} position={[0, 0.16, 0]} scale={1.3}>
            <group ref={kepala}>
                <Bagian geometri={kepalaGeo} warna={WARNA.kepala} />
                <lineSegments geometry={sambunganKepala}>
                    <lineBasicMaterial color={WARNA.sambungan} />
                </lineSegments>
                {/* panel trapesium di dahi, mengikuti lengkung kubah */}
                <mesh geometry={panel.geometri}>
                    <meshToonMaterial color={WARNA.panel} gradientMap={ambilGradasi()} side={THREE.DoubleSide} />
                </mesh>
                <mesh geometry={panel.tepi}>
                    <meshBasicMaterial color={WARNA.hitam} />
                </mesh>
                {[-1, 1].map((sisi) => (
                    <Bagian key={sisi} geometri={g.telinga} warna={WARNA.telinga} position={[sisi * (KA), Y_WAJAH, 0]} rotation={[0, 0, Math.PI / 2]} />
                ))}
                <Antena sisi={-1} refAntena={antenaKiri} bola={g.bolaAntena} />
                <Antena sisi={1} refAntena={antenaKanan} bola={g.bolaAntena} />
                <Mata x={-0.28} refIris={irisKiri} cincin={g.cincin} iris={g.iris} kilau={g.kilau} />
                <Mata x={0.28} refIris={irisKanan} cincin={g.cincin} iris={g.iris} kilau={g.kilau} />
            </group>

            {/* badan bersegi; bagian atasnya tertutup kepala seperti di banner */}
            <Bagian geometri={badan} warnaSimpul position={[0, yBadan, 0]} />
            <lineSegments geometry={sambungan} position={[0, yBadan, 0]}>
                <lineBasicMaterial color={WARNA.sambungan} />
            </lineSegments>
            {[-1, 1].map((sisi) => (
                <Bagian key={sisi} geometri={g.kaki} warna={WARNA.kaki} position={[sisi * 0.28, -1.31, 0.1]} scale={[1.05, 0.62, 1.1]} />
            ))}
            <Bayangan />
        </group>
    );
}
