<?php

namespace App\Http\Controllers\Konten;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\GambarKonten;
use App\Support\JenisKonten;
use App\Support\KontenSitus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Tambah, ubah, hapus, dan urutkan daftar konten website (lihat JenisKonten). */
class DaftarKontenController extends Controller
{
    public function index(string $jenis)
    {
        $def = JenisKonten::ambil($jenis);

        return view('konten.daftar', [
            'jenis'      => $jenis,
            'def'        => $def,
            'items'      => $this->query($def)
                ->when($jenis === 'event', fn ($q) => $q->orderByDesc('tanggal_mulai'))
                ->orderBy('urutan')->orderBy('id')->get(),
            'kolomJudul' => JenisKonten::kolomJudul($def),
        ]);
    }

    public function store(Request $request, string $jenis)
    {
        $def = JenisKonten::ambil($jenis);
        $data = $this->dataForm($request, $def);

        $item = new $def['model']($data + ($def['filter'] ?? []));
        $item->urutan = (int) $this->query($def)->max('urutan') + 1;
        $item->save();

        $this->selesai($item, $def, 'menambah');

        return redirect()->route('konten.daftar.index', $jenis)->with('success', ucfirst($def['satuan']) . ' ditambahkan.');
    }

    public function update(Request $request, string $jenis, int $id)
    {
        $def = JenisKonten::ambil($jenis);
        $item = $this->query($def)->findOrFail($id);

        $item->fill($this->dataForm($request, $def, $item))->save();
        $this->selesai($item, $def, 'mengubah');

        return redirect()->route('konten.daftar.index', $jenis)->with('success', ucfirst($def['satuan']) . ' disimpan.');
    }

    public function destroy(string $jenis, int $id)
    {
        $def = JenisKonten::ambil($jenis);
        $item = $this->query($def)->findOrFail($id);

        foreach (JenisKonten::kolomGambar($def) as $kolom) {
            GambarKonten::hapus($item->{$kolom});
        }
        $item->delete();
        $this->selesai($item, $def, 'menghapus');

        return redirect()->route('konten.daftar.index', $jenis)->with('success', ucfirst($def['satuan']) . ' dihapus.');
    }

    /** ids[] = urutan baru dari atas ke bawah. */
    public function urutan(Request $request, string $jenis)
    {
        $def = JenisKonten::ambil($jenis);
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']])['ids'];

        DB::transaction(function () use ($def, $ids) {
            foreach (array_values($ids) as $posisi => $id) {
                $this->query($def)->whereKey($id)->update(['urutan' => $posisi]);
            }
        });
        KontenSitus::lupakanCache();

        return redirect()->route('konten.daftar.index', $jenis)->with('success', 'Urutan disimpan.');
    }

    private function query(array $def): Builder
    {
        return $def['model']::query()->where($def['filter'] ?? []);
    }

    private function dataForm(Request $request, array $def, ?Model $item = null): array
    {
        $pesan = collect(JenisKonten::kolomGambar($def))->flatMap(fn ($k) => GambarKonten::pesan($k))->all();
        $valid = $request->validate(JenisKonten::aturan($def), $pesan, $this->namaIsian($def));
        $data = ['tampil' => $request->boolean('tampil')];

        foreach ($def['kolom'] as $nama => $k) {
            if ($k['tipe'] === 'gambar') {
                if ($request->hasFile($nama)) {
                    $data[$nama] = GambarKonten::simpan($request->file($nama), 'situs/' . $nama, $k['lebar'] ?? 1920, $k['foto'] ?? false);
                    GambarKonten::hapus($item?->{$nama});
                }
                continue;
            }

            foreach (str_starts_with($k['tipe'], 'dwibahasa') ? ["{$nama}_id", "{$nama}_en"] : [$nama] as $kolom) {
                $data[$kolom] = $valid[$kolom] ?? null;
            }
        }

        return $data;
    }

    /** Nama isian yang ramah untuk pesan validasi, mis. "Pertanyaan (Indonesia)". */
    private function namaIsian(array $def): array
    {
        $nama = [];
        foreach ($def['kolom'] as $kolom => $k) {
            if (str_starts_with($k['tipe'], 'dwibahasa')) {
                $nama["{$kolom}_id"] = $k['label'] . ' (Indonesia)';
                $nama["{$kolom}_en"] = $k['label'] . ' (English)';
            } else {
                $nama[$kolom] = $k['label'];
            }
        }

        return $nama;
    }

    private function selesai(Model $item, array $def, string $aksi): void
    {
        KontenSitus::lupakanCache();
        $judul = $item->{JenisKonten::kolomJudul($def)};
        ActivityLog::catat('konten', $aksi, ucfirst($aksi) . " {$def['satuan']} website: {$judul}", $aksi === 'menghapus' ? null : $item);
    }
}
