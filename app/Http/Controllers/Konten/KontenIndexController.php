<?php

namespace App\Http\Controllers\Konten;

use App\Http\Controllers\Controller;
use App\Models\Situs\Kompetisi;
use App\Models\Situs\Pengaturan;
use App\Support\JenisKonten;

/** Ringkasan panel Konten Website (website publik officialmyrobo.com). */
class KontenIndexController extends Controller
{
    public function __invoke()
    {
        $daftar = collect(JenisKonten::semua())->map(fn ($def) => [
            'judul'  => $def['judul'],
            'total'  => $def['model']::where($def['filter'] ?? [])->count(),
            'tampil' => $def['model']::where($def['filter'] ?? [])->where('tampil', true)->count(),
        ]);

        return view('konten.index', [
            'daftar'    => $daftar,
            'kompetisi' => ['total' => Kompetisi::count(), 'tampil' => Kompetisi::where('tampil', true)->count()],
            'waKosong'  => blank(Pengaturan::ambil('wa_nomor')),
        ]);
    }
}
