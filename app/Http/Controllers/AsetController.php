<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Cabang;
use App\Support\Akses;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AsetController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'q'         => 'nullable|string|max:100',
            'kategori'  => 'nullable|string|max:100',
            'kondisi'   => 'nullable|in:' . implode(',', array_keys(Aset::KONDISI)),
            'cabang_id' => 'nullable|integer',
        ]);

        $cabangId = Akses::cabangFilter($request->cabang_id);

        $dasar = Aset::query()->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId));

        $asets = (clone $dasar)
            ->with('cabang')
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('kode_aset', 'like', "%{$v}%")
                ->orWhere('nama', 'like', "%{$v}%")
                ->orWhere('spesifikasi', 'like', "%{$v}%")))
            ->when($request->kategori, fn ($q, $v) => $q->where('kategori', $v))
            ->when($request->kondisi, fn ($q, $v) => $q->where('kondisi', $v))
            ->orderBy('kategori')
            ->orderBy('kode_aset')
            ->paginate(25)
            ->withQueryString();

        $ringkasan = (clone $dasar)
            ->selectRaw("COUNT(*) as item, COALESCE(SUM(jumlah),0) as unit, COALESCE(SUM(total_harga),0) as nilai,
                         COALESCE(SUM(CASE WHEN kondisi <> 'baik' THEN jumlah ELSE 0 END),0) as unit_rusak")
            ->first();

        $kategoriList = (clone $dasar)->distinct()->orderBy('kategori')->pluck('kategori');

        $cabangs = Akses::tanpaBatas() ? Cabang::orderBy('nama_cabang')->get() : collect();
        $cabangSaya = auth()->user()->cabang;

        return view('aset.index', [
            'asets'        => $asets,
            'ringkasan'    => $ringkasan,
            'kategoriList' => $kategoriList,
            'cabangs'      => $cabangs,
            'kodeSaran'    => Aset::kodeBerikutnya($cabangSaya),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $data['cabang_id'] = $this->cabangTujuan($request);

        if (blank($data['kode_aset'] ?? null)) {
            $data['kode_aset'] = Aset::kodeBerikutnya(Cabang::find($data['cabang_id']), $data['tahun_pembelian'] ?? null);
        }

        Aset::create($data);

        return back()->with('success', 'Aset berhasil ditambahkan.');
    }

    public function update(Request $request, Aset $aset)
    {
        $data = $this->validasi($request, $aset);
        $data['cabang_id'] = $this->cabangTujuan($request, $aset);

        if (blank($data['kode_aset'] ?? null)) {
            unset($data['kode_aset']);
        }

        $aset->update($data);

        return back()->with('success', 'Aset berhasil diperbarui.');
    }

    public function destroy(Aset $aset)
    {
        $aset->delete();

        return back()->with('success', 'Aset berhasil dihapus.');
    }

    private function validasi(Request $request, ?Aset $aset = null): array
    {
        return $request->validate([
            'kode_aset'       => ['nullable', 'string', 'max:50', Rule::unique('asets', 'kode_aset')->ignore($aset?->id)],
            'kategori'        => 'required|string|max:100',
            'nama'            => 'required|string|max:255',
            'spesifikasi'     => 'nullable|string|max:2000',
            'tahun_pembelian' => 'nullable|integer|min:1980|max:' . (now()->year + 1),
            'harga'           => 'required|integer|min:0|max:100000000000',
            'kondisi'         => 'required|in:' . implode(',', array_keys(Aset::KONDISI)),
            'jumlah'          => 'required|integer|min:1|max:100000',
            'keterangan'      => 'nullable|string|max:500',
        ], [
            'kode_aset.unique' => 'Kode aset ini sudah dipakai.',
        ]);
    }

    /** Superadmin/admin memilih cabang; role lain selalu cabangnya sendiri. */
    private function cabangTujuan(Request $request, ?Aset $aset = null): ?int
    {
        if (! Akses::tanpaBatas()) {
            return auth()->user()->cabang_id;
        }

        $request->validate(['cabang_id' => 'nullable|exists:cabangs,id']);

        return $request->filled('cabang_id') ? (int) $request->cabang_id : $aset?->cabang_id;
    }
}
