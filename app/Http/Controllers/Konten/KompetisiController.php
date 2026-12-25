<?php

namespace App\Http\Controllers\Konten;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Situs\Juara;
use App\Models\Situs\Kompetisi;
use App\Models\Situs\KompetisiFoto;
use App\Support\GambarKonten;
use App\Support\KontenSitus;
use Illuminate\Http\Request;

/** Kompetisi & prestasi: data event, galeri foto, dan daftar juara. */
class KompetisiController extends Controller
{
    public function index()
    {
        return view('konten.kompetisi.index', [
            'items' => Kompetisi::withCount(['foto', 'juara'])->orderByDesc('tanggal')->orderByDesc('id')->get(),
        ]);
    }

    public function create()
    {
        return view('konten.kompetisi.form', ['k' => new Kompetisi(['tampil' => true])]);
    }

    public function store(Request $request)
    {
        $k = new Kompetisi($this->dataForm($request));
        $k->save();
        $this->selesai($k, 'menambah');

        return redirect()->route('konten.kompetisi.edit', $k)
            ->with('success', 'Kompetisi ditambahkan. Sekarang Anda bisa menambah foto dan daftar juara.');
    }

    public function edit(Kompetisi $kompetisi)
    {
        return view('konten.kompetisi.form', ['k' => $kompetisi->load(['foto', 'juara'])]);
    }

    public function update(Request $request, Kompetisi $kompetisi)
    {
        $kompetisi->fill($this->dataForm($request, $kompetisi))->save();
        $this->selesai($kompetisi, 'mengubah');

        return redirect()->route('konten.kompetisi.edit', $kompetisi)->with('success', 'Kompetisi disimpan.');
    }

    public function destroy(Kompetisi $kompetisi)
    {
        GambarKonten::hapus($kompetisi->sampul);
        foreach ($kompetisi->foto as $f) {
            GambarKonten::hapus($f->path);
        }
        foreach ($kompetisi->juara as $j) {
            GambarKonten::hapus($j->foto);
        }
        $kompetisi->delete();
        $this->selesai($kompetisi, 'menghapus');

        return redirect()->route('konten.kompetisi.index')->with('success', 'Kompetisi dihapus.');
    }

    public function simpanFoto(Request $request, Kompetisi $kompetisi)
    {
        $request->validate([
            // dibatasi 10: hosting bersama punya batas ukuran kiriman dan waktu proses per permintaan
            'foto'          => ['required', 'array', 'max:10'],
            'foto.*'        => GambarKonten::aturan(),
            'keterangan_id' => ['nullable', 'string', 'max:255'],
            'keterangan_en' => ['nullable', 'string', 'max:255'],
        ], GambarKonten::pesan('foto.*') + ['foto.max' => 'Maksimal 10 foto sekali unggah.'], ['foto' => 'Foto', 'foto.*' => 'Foto']);

        $urutan = (int) $kompetisi->foto()->max('urutan');
        foreach ($request->file('foto') as $file) {
            @set_time_limit(60);   // waktu proses diperpanjang per foto, bukan untuk seluruh kiriman
            $kompetisi->foto()->create([
                'path'          => GambarKonten::simpan($file, 'situs/kompetisi'),
                'keterangan_id' => $request->input('keterangan_id'),
                'keterangan_en' => $request->input('keterangan_en'),
                'urutan'        => ++$urutan,
            ]);
        }
        $this->selesai($kompetisi, 'mengubah', 'menambah foto');

        return back()->with('success', count($request->file('foto')) . ' foto ditambahkan.');
    }

    public function hapusFoto(Kompetisi $kompetisi, KompetisiFoto $foto)
    {
        abort_unless($foto->kompetisi_id === $kompetisi->id, 404);
        GambarKonten::hapus($foto->path);
        $foto->delete();
        $this->selesai($kompetisi, 'mengubah', 'menghapus foto');

        return back()->with('success', 'Foto dihapus.');
    }

    public function simpanJuara(Request $request, Kompetisi $kompetisi)
    {
        $data = $request->validate([
            'nama'        => ['required', 'string', 'max:255'],
            'peringkat'   => ['nullable', 'string', 'max:60'],
            'kategori_id' => ['nullable', 'string', 'max:255'],
            'kategori_en' => ['nullable', 'string', 'max:255'],
            'foto'        => ['nullable', ...GambarKonten::aturan()],
        ], GambarKonten::pesan('foto'), ['nama' => 'Nama siswa', 'kategori_id' => 'Kategori (Indonesia)', 'foto' => 'Foto']);

        if ($request->hasFile('foto')) {
            $data['foto'] = GambarKonten::simpan($request->file('foto'), 'situs/juara', 800);
        }
        $data['urutan'] = (int) $kompetisi->juara()->max('urutan') + 1;
        $kompetisi->juara()->create($data);
        $this->selesai($kompetisi, 'mengubah', 'menambah juara ' . $data['nama']);

        return back()->with('success', 'Juara ditambahkan.');
    }

    public function hapusJuara(Kompetisi $kompetisi, Juara $juara)
    {
        abort_unless($juara->kompetisi_id === $kompetisi->id, 404);
        GambarKonten::hapus($juara->foto);
        $juara->delete();
        $this->selesai($kompetisi, 'mengubah', 'menghapus juara ' . $juara->nama);

        return back()->with('success', 'Juara dihapus.');
    }

    private function dataForm(Request $request, ?Kompetisi $k = null): array
    {
        $data = $request->validate([
            'nama_id'      => ['required', 'string', 'max:255'],
            'nama_en'      => ['nullable', 'string', 'max:255'],
            'slug'         => ['nullable', 'string', 'max:120', 'alpha_dash'],
            'tanggal'      => ['nullable', 'date'],
            'lokasi'       => ['nullable', 'string', 'max:255'],
            'deskripsi_id' => ['nullable', 'string', 'max:5000'],
            'deskripsi_en' => ['nullable', 'string', 'max:5000'],
            'sampul'       => ['nullable', ...GambarKonten::aturan()],
        ], GambarKonten::pesan('sampul'), ['nama_id' => 'Nama kompetisi (Indonesia)', 'slug' => 'Alamat halaman', 'sampul' => 'Foto sampul']);

        unset($data['sampul']);
        if ($request->hasFile('sampul')) {
            $data['sampul'] = GambarKonten::simpan($request->file('sampul'), 'situs/kompetisi');
            GambarKonten::hapus($k?->sampul);
        }
        if (blank($data['slug'] ?? null)) {
            unset($data['slug']);   // dibuat otomatis dari nama (baru) atau dipertahankan (ubah)
        }

        return $data + ['tampil' => $request->boolean('tampil'), 'di_beranda' => $request->boolean('di_beranda')];
    }

    private function selesai(Kompetisi $k, string $aksi, ?string $rincian = null): void
    {
        KontenSitus::lupakanCache();
        $teks = ucfirst($aksi) . ' kompetisi website: ' . $k->nama_id . ($rincian ? " ({$rincian})" : '');
        ActivityLog::catat('konten', $aksi, $teks, $aksi === 'menghapus' ? null : $k);
    }
}
