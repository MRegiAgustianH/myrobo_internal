<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use App\Models\Sekolah;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Mencatat siapa mengunduh / mencetak dokumen berisi data pribadi atau keuangan.
 * Hanya unduhan yang berhasil (status 200) yang dicatat.
 */
class CatatUnduhan
{
    private const LABEL = [
        'absensi.rekap.export-pdf'       => 'Mengunduh rekap absensi (PDF)',
        'absensi.rekap.export-excel'     => 'Mengunduh rekap absensi (Excel)',
        'pembayaran.rekap.export-pdf'    => 'Mengunduh rekap pembayaran (PDF)',
        'pembayaran.rekap.export-excel'  => 'Mengunduh rekap pembayaran (Excel)',
        'pembayaran.invoice.pdf'         => 'Mencetak invoice',
        'rapor.cetak'                    => 'Mencetak rapor',
        'instruktur.rapor.cetak'         => 'Mencetak rapor',
    ];

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if ($response->getStatusCode() === 200) {
            $nama = $request->route()?->getName();
            $deskripsi = self::LABEL[$nama] ?? 'Mengunduh dokumen';

            $rincian = array_filter([
                'sekolah' => $request->filled('sekolah_id') ? Sekolah::find($request->sekolah_id)?->nama_sekolah : null,
                'periode' => $this->periode($request),
            ]);

            if ($rincian) {
                $deskripsi .= ' — ' . implode(', ', $rincian);
            }

            $subject = collect($request->route()?->parameters() ?? [])->first(fn ($p) => $p instanceof Model);

            ActivityLog::catat('ekspor', 'mengunduh', $deskripsi, subject: $subject);
        }

        return $response;
    }

    private function periode(Request $request): ?string
    {
        if ($request->filled('tanggal_mulai') && $request->filled('tanggal_selesai')) {
            return $request->tanggal_mulai . ' s/d ' . $request->tanggal_selesai;
        }

        if ($request->filled('periode')) {
            return "TA {$request->tahun_ajaran} {$request->semester} periode {$request->periode}";
        }

        if ($request->filled('bulan') && $request->filled('tahun')) {
            return \Carbon\Carbon::create()->month((int) $request->bulan)->translatedFormat('F') . ' ' . $request->tahun;
        }

        return null;
    }
}
