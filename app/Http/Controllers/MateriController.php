<?php

namespace App\Http\Controllers;

use App\Models\Materi;
use Illuminate\Http\Request;

class MateriController extends Controller
{
    /**
     * Daftar materi
     */
    public function index()
    {
        $materis = Materi::withCount('kompetensis')
            ->orderBy('nama_materi')
            ->paginate(10);

        return view('admin.materi.index', compact('materis'));
    }

    /**
     * Simpan materi
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_materi' => 'required|string|max:255',
            'deskripsi'   => 'nullable|string',
            'status'      => 'required|in:aktif,nonaktif',
        ]);

        Materi::create($validated);

        return back()->with('success', 'Materi berhasil ditambahkan');
    }

    /**
     * Update materi
     */
    public function update(Request $request, Materi $materi)
    {
        $validated = $request->validate([
            'nama_materi' => 'required|string|max:255',
            'deskripsi'   => 'nullable|string',
            'status'      => 'required|in:aktif,nonaktif',
        ]);

        $materi->update($validated);

        return back()->with('success', 'Materi berhasil diperbarui');
    }

    /**
     * Hapus materi
     */
    public function destroy(Materi $materi)
    {
        if ($materi->kompetensis()->exists()) {
            return back()->with(
                'error',
                'Materi tidak dapat dihapus karena masih memiliki kompetensi'
            );
        }

        // Modul ikut terhapus oleh database, tetapi file PDF-nya akan tertinggal di server.
        if ($materi->moduls()->exists()) {
            return back()->with(
                'error',
                'Materi tidak dapat dihapus karena masih memiliki modul'
            );
        }

        $materi->delete();

        return back()->with('success', 'Materi berhasil dihapus');
    }
}
