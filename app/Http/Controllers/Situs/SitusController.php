<?php

namespace App\Http\Controllers\Situs;

use App\Http\Controllers\Controller;
use App\Models\Situs;
use App\Models\Situs\Kompetisi;
use Illuminate\Support\Facades\Cache;

/**
 * Halaman website publik. Data tiap halaman di-cache per bahasa dan dihapus
 * setiap kali konten disimpan dari panel (KontenSitus::lupakanCache).
 */
class SitusController extends Controller
{
    public function beranda()
    {
        $data = $this->data('situs.beranda', fn () => [
            'event'      => Situs\Event::tampil()->reorder()->orderBy('tanggal_mulai')->orderBy('id')->get(),
            'keunggulan' => Situs\Keunggulan::tampil()->get(),
            'kursus'     => Situs\Kursus::tampil()->get(),
            'belajar'    => Situs\Materi::tampil()->where('jenis', 'belajar')->get(),
            'metode'     => Situs\Materi::tampil()->where('jenis', 'metode')->get(),
            'prestasi'   => Kompetisi::tampil()->where('di_beranda', true)->with('juara')
                ->reorder()->orderByDesc('tanggal')->orderByDesc('id')->limit(4)->get(),
            'mitra'      => Situs\Mitra::tampil()->get(),
            'lokasi'     => Situs\Lokasi::tampil()->get(),
            'testimoni'  => Situs\Testimoni::tampil()->get(),
            'faq'        => Situs\Faq::tampil()->get(),
        ]);

        // Disaring di luar cache supaya event yang lewat langsung hilang. Cache dari versi sebelum ada event belum punya kuncinya.
        $data['event'] = collect($data['event'] ?? [])->filter->akanDatang()->values();

        return view('situs.beranda', $data);
    }

    public function kursus()
    {
        return view('situs.kursus', $this->data('situs.kursus', fn () => [
            'kursus' => Situs\Kursus::tampil()->get(),
        ]));
    }

    public function kompetisi()
    {
        return view('situs.kompetisi.index', $this->data('situs.kompetisi', fn () => [
            'kompetisi' => Kompetisi::tampil()->withCount('juara')
                ->reorder()->orderByDesc('tanggal')->orderByDesc('id')->get(),
        ]));
    }

    public function kompetisiDetail(Kompetisi $kompetisi)
    {
        abort_unless($kompetisi->tampil, 404);

        return view('situs.kompetisi.show', ['k' => $kompetisi->load(['foto', 'juara'])]);
    }

    public function programSekolah()
    {
        return view('situs.program-sekolah', $this->data('situs.program-sekolah', fn () => [
            'mitra'  => Situs\Mitra::tampil()->get(),
            'metode' => Situs\Materi::tampil()->where('jenis', 'metode')->get(),
        ]));
    }

    public function tentang()
    {
        return view('situs.tentang-kami', $this->data('situs.tentang', fn () => [
            'keunggulan' => Situs\Keunggulan::tampil()->get(),
            'lokasi'     => Situs\Lokasi::tampil()->get(),
        ]));
    }

    public function sitemap()
    {
        $halaman = ['situs.beranda', 'situs.kursus', 'situs.kompetisi', 'situs.program-sekolah', 'situs.tentang'];
        $url = [];
        foreach (['id', 'en'] as $bahasa) {
            foreach ($halaman as $nama) {
                $url[] = situs_route($nama, [], $bahasa);
            }
            foreach (Kompetisi::where('tampil', true)->pluck('slug') as $slug) {
                $url[] = situs_route('situs.kompetisi.show', $slug, $bahasa);
            }
        }

        return response()->view('situs.sitemap', ['url' => $url])->header('Content-Type', 'application/xml');
    }

    private function data(string $kunci, \Closure $ambil): array
    {
        return Cache::remember($kunci . '.' . app()->getLocale(), now()->addDay(), $ambil);
    }
}
