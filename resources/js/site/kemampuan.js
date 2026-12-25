// Seberapa berat efek yang boleh dijalankan perangkat ini (DESIGN.md: gerak di HP / reduced-motion).

export function gerakMinimal() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

export function layarKecil() {
    return window.matchMedia('(max-width: 767px)').matches;
}

let webglTersedia;
function cekWebGL() {
    if (webglTersedia !== undefined) return webglTersedia;
    try {
        const kanvas = document.createElement('canvas');
        const gl = kanvas.getContext('webgl2') || kanvas.getContext('webgl');
        webglTersedia = !!gl;
        gl?.getExtension('WEBGL_lose_context')?.loseContext();
    } catch {
        webglTersedia = false;
    }
    return webglTersedia;
}

/** WebGL hanya di layar lebar, perangkat cukup kuat, dan tanpa reduced-motion. */
export function bolehWebGL() {
    if (gerakMinimal() || layarKecil()) return false;
    if ((navigator.hardwareConcurrency ?? 8) < 4) return false;   // 2 inti: perangkat lemah
    if ((navigator.deviceMemory ?? 8) < 4) return false;
    return cekWebGL();
}
