<?php

namespace App\Http\Controllers;

use App\Models\Materi;
use App\Models\MateriModul;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class MateriModulController extends Controller
{
    private const PESAN = [
        'file_pdf.required' => 'File PDF wajib dipilih.',
        'file_pdf.mimes'    => 'File modul harus berupa PDF.',
        'file_pdf.max'      => 'Ukuran PDF maksimal 5 MB.',
        'file_pdf.uploaded' => 'File gagal diunggah. Pastikan ukurannya tidak melebihi 5 MB.',
    ];

    public function index(Materi $materi)
    {
        $materi->load('moduls');

        return view('admin.materi.modul.index', compact('materi'));
    }

    public function store(Request $request, Materi $materi)
    {
        $request->validate([
            'judul_modul' => 'required|string|max:255',
            'urutan'      => 'required|integer|min:1',
            'file_pdf'    => 'required|file|mimes:pdf|max:5120',
            'status'      => 'required|in:aktif,nonaktif',
        ], self::PESAN);

        $path = $request->file('file_pdf')
            ->store('materi/' . $materi->id, 'public');

        MateriModul::create([
            'materi_id'   => $materi->id,
            'judul_modul' => $request->judul_modul,
            'urutan'      => $request->urutan,
            'file_pdf'    => $path,
            'status'      => $request->status,
        ]);

        return redirect()
            ->route('materi.modul.index', $materi->id)
            ->with('success', 'Modul berhasil ditambahkan');
    }

    public function update(Request $request, MateriModul $modul)
    {
        $request->validate([
            'judul_modul' => 'required|string|max:255',
            'urutan'      => 'required|integer|min:1',
            'file_pdf'    => 'nullable|file|mimes:pdf|max:5120',
            'status'      => 'required|in:aktif,nonaktif',
        ], self::PESAN);

        if ($request->hasFile('file_pdf')) {
            if ($modul->file_pdf && Storage::disk('public')->exists($modul->file_pdf)) {
                Storage::disk('public')->delete($modul->file_pdf);
            }

            $modul->file_pdf = $request->file('file_pdf')
                ->store('materi/' . $modul->materi_id, 'public');
        }

        $modul->update([
            'judul_modul' => $request->judul_modul,
            'urutan'      => $request->urutan,
            'status'      => $request->status,
        ]);

        return redirect()
            ->route('materi.modul.index', $modul->materi_id)
            ->with('success', 'Modul berhasil diperbarui');
    }

    public function download(MateriModul $modul)
    {
        if (!Storage::disk('public')->exists($modul->file_pdf)) {
            abort(404, 'File tidak ditemukan');
        }

        return Storage::disk('public')->download(
            $modul->file_pdf,
            $this->namaFile($modul)
        );
    }

    public function destroy(MateriModul $modul)
    {
        if ($modul->file_pdf && Storage::disk('public')->exists($modul->file_pdf)) {
            Storage::disk('public')->delete($modul->file_pdf);
        }

        $materiId = $modul->materi_id;
        $modul->delete();

        return redirect()
            ->route('materi.modul.index', $materiId)
            ->with('success', 'Modul berhasil dihapus');
    }

    /** Judul boleh memuat garis miring, nama file tidak. */
    private function namaFile(MateriModul $modul): string
    {
        return str_replace(['/', '\\'], '-', $modul->judul_modul) . '.pdf';
    }

    public function preview(MateriModul $modul)
    {
        if (!Storage::disk('public')->exists($modul->file_pdf)) {
            abort(404, 'File tidak ditemukan');
        }

        return Storage::disk('public')->response(
            $modul->file_pdf,
            $this->namaFile($modul),
            ['Content-Type' => 'application/pdf']
        );
    }
}