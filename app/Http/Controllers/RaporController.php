<?php

namespace App\Http\Controllers;

use App\Models\Rapor;
use App\Models\RaporTemplate;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Cetak rapor PDF.
 *
 * Rapor tidak dibuat di sini: alurnya Penugasan Rapor → diisi instruktur
 * (InstrukturRaporController) → diverifikasi admin (AdminRaporVerifikasiController).
 */
class RaporController extends Controller
{
    public function cetak(Rapor $rapor)
    {
        $rapor->load([
            'peserta',
            'semester',
            'sekolah',
            'tugas.materi',
            'materiRef',
            'skors',
            'nilaiRapors.indikatorKompetensi.kompetensi',
        ]);

        return self::pdfRapor($rapor, RaporTemplate::untukRapor($rapor))
            ->stream('rapor-' . $rapor->peserta->nama . '.pdf');
    }

    /** Dipakai cetak rapor sungguhan dan pratinjau di menu Template Rapor. */
    public static function pdfRapor(Rapor $rapor, RaporTemplate $template)
    {
        // rapor lama (C/B/SB per indikator) tetap dicetak dengan tampilan lamanya
        $view = $rapor->formatLama() ? 'admin.rapor.cetak-kompetensi' : 'admin.rapor.cetak';

        return Pdf::loadView($view, compact('rapor', 'template'))
            ->setPaper(RaporTemplate::KERTAS[$template->ukuran_kertas] ?? RaporTemplate::KERTAS['A4'], 'portrait');
    }

    public function cetakInstruktur(Rapor $rapor)
    {
        // pastikan rapor milik tugas instruktur ini
        abort_if($rapor->tugas->instruktur_id !== auth()->id(), 403);

        // hanya boleh cetak jika sudah disetujui
        abort_if($rapor->status !== 'approved', 403, 'Rapor belum disetujui admin');

        return $this->cetak($rapor);
    }
}
