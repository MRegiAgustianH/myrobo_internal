<?php

namespace App\Http\Controllers;

use App\Models\KomponenPenilaian;
use Illuminate\Http\Request;

/**
 * Daftar komponen penilaian rapor (berlaku untuk semua cabang & materi).
 * Rapor yang sudah dinilai menyimpan salinan komponennya, jadi mengubah daftar ini
 * hanya berpengaruh pada rapor yang dinilai sesudahnya.
 */
class KomponenPenilaianController extends Controller
{
    public function store(Request $request)
    {
        KomponenPenilaian::create($this->validasi($request) + ['aktif' => true]);

        return $this->kembali('Komponen penilaian ditambahkan.');
    }

    public function update(Request $request, KomponenPenilaian $komponen)
    {
        $data = $this->validasi($request);
        $data['aktif'] = $request->boolean('aktif');
        $komponen->update($data);

        return $this->kembali('Komponen penilaian diperbarui.');
    }

    public function destroy(KomponenPenilaian $komponen)
    {
        // sudah dipakai di rapor → cukup dinonaktifkan supaya riwayat tetap utuh
        if (\App\Models\RaporSkor::where('komponen_penilaian_id', $komponen->id)->exists()) {
            $komponen->update(['aktif' => false]);

            return $this->kembali('Komponen sudah dipakai di rapor, jadi dinonaktifkan (tidak muncul di penilaian berikutnya).');
        }

        $komponen->delete();

        return $this->kembali('Komponen penilaian dihapus.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'aspek'      => 'required|in:' . implode(',', array_keys(KomponenPenilaian::ASPEK)),
            'nama'       => 'required|string|max:100',
            'keterangan' => 'nullable|string|max:255',
            'urutan'     => 'required|integer|min:0|max:999',
        ]);
    }

    private function kembali(string $pesan)
    {
        return redirect()->to(url()->previous() . '#komponen')->with('success', $pesan);
    }
}
