<?php

namespace App\Http\Controllers;

use App\Models\TarifGaji;
use App\Models\Sekolah;
use Illuminate\Http\Request;

class TarifGajiController extends Controller
{
    public function index(Request $request)
    {
        $query = TarifGaji::with('sekolah');

        if ($request->filled('jenis')) {
            $query->where('jenis_jadwal', $request->jenis);
        }

        $tarifs = $query->orderBy('jenis_jadwal')->get();

        return view('tarif-gaji.index', compact('tarifs'));
    }


    public function create()
    {
        $sekolahs = Sekolah::orderBy('nama_sekolah')->get();
        return view('tarif-gaji.create', compact('sekolahs'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'jenis_jadwal' => 'required|in:sekolah,home_private',
            'tarif'        => 'required|numeric|min:0',
            'sekolah_id'   => 'nullable|exists:sekolahs,id',
        ]);

        // home private HARUS tanpa sekolah
        if ($request->jenis_jadwal === 'home_private') {
            $request->merge(['sekolah_id' => null]);
        }

        TarifGaji::updateOrCreate(
            [
                'jenis_jadwal' => $request->jenis_jadwal,
                'sekolah_id'   => $request->sekolah_id,
            ],
            [
                'tarif' => $request->tarif,
            ]
        );

        return redirect()
            ->route('tarif-gaji.index')
            ->with('success', 'Tarif gaji berhasil disimpan');
    }

    public function edit(TarifGaji $tarifGaji)
    {
        $sekolahs = Sekolah::orderBy('nama_sekolah')->get();
        return view('tarif-gaji.edit', compact('tarifGaji', 'sekolahs'));
    }

    public function update(Request $request, TarifGaji $tarifGaji)
    {
        $request->validate([
            'tarif' => 'required|numeric|min:0',
        ]);

        $tarifGaji->update([
            'tarif' => $request->tarif,
        ]);

        return redirect()
            ->route('tarif-gaji.index')
            ->with('success', 'Tarif gaji diperbarui');
    }

    public function destroy(TarifGaji $tarifGaji)
    {
        $tarifGaji->delete();
        return back()->with('success', 'Tarif gaji dihapus');
    }

    public function quickStore(Request $request)
    {
        $request->validate([
            'jenis_jadwal'    => 'required|in:sekolah,home_private',
            'tarif'           => 'required|integer|min:1',
            'sekolah_id'      => 'required_if:jenis_jadwal,sekolah|nullable|exists:sekolahs,id',
            // kosong = tarif standar home private untuk cabang ini
            'home_private_id' => 'nullable|exists:home_privates,id',
        ], [
            'sekolah_id.required_if' => 'Pilih sekolah yang tarifnya akan diatur.',
            'tarif.min'              => 'Tarif harus lebih dari 0.',
        ]);

        $where = ['jenis_jadwal' => $request->jenis_jadwal];

        if ($request->jenis_jadwal === 'home_private') {
            $where['sekolah_id'] = null;
            $where['home_private_id'] = $request->home_private_id;

            if ($request->home_private_id) {
                $homePrivate = \App\Models\HomePrivate::findOrFail($request->home_private_id);
                abort_unless(\App\Support\Akses::bolehModel($homePrivate), 403, 'Peserta ini bukan milik cabang Anda.');
                $cabangId = $homePrivate->cabang_id;
            } else {
                // tarif standar home private: satu per cabang
                $cabangId = \App\Support\Akses::tanpaBatas() ? ($request->integer('cabang_id') ?: null) : auth()->user()->cabang_id;
                $where['cabang_id'] = $cabangId;
            }
        } else {
            $sekolah = \App\Models\Sekolah::findOrFail($request->sekolah_id);
            abort_unless(\App\Support\Akses::bolehModel($sekolah), 403, 'Sekolah ini bukan milik cabang Anda.');
            $where['sekolah_id'] = $sekolah->id;
            $where['home_private_id'] = null;
            $cabangId = $sekolah->cabang_id;
        }

        TarifGaji::updateOrCreate($where, [
            'tarif'     => $request->integer('tarif'),
            'cabang_id' => $cabangId,
        ]);

        return back()->with('success', 'Tarif gaji berhasil disimpan');
    }

}
