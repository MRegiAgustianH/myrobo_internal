<?php

// Memeriksa hasil `npm run build`: bundel situs terpisah dan ringan. Dilewati bila belum di-build.

function manifestSitus(): ?array
{
    $path = public_path('build/manifest.json');

    return is_file($path) ? json_decode(file_get_contents($path), true) : null;
}

test('manifest memuat entry situs terpisah dari internal', function () {
    $m = manifestSitus() ?? $this->markTestSkipped('Belum di-build');
    expect($m)->toHaveKeys(['resources/js/site/main.jsx', 'resources/css/site.css', 'resources/js/app.js']);
});

test('entry situs kecil: React dan three.js dimuat terpisah saat dibutuhkan', function () {
    $m = manifestSitus() ?? $this->markTestSkipped('Belum di-build');
    $entry = $m['resources/js/site/main.jsx'];
    $ukuran = filesize(public_path('build/' . $entry['file']));

    expect($ukuran)->toBeLessThan(20 * 1024)
        ->and($entry['dynamicImports'] ?? [])->not->toBeEmpty();

    // chunk yang dimuat langsung bersama entry (imports) tidak boleh berisi three.js
    foreach ($entry['imports'] ?? [] as $kunci) {
        $isi = file_get_contents(public_path('build/' . $m[$kunci]['file']));
        expect($isi)->not->toContain('WebGLRenderer');
    }
});
