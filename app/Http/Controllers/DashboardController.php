<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Cabang;
use App\Models\Jadwal;
use App\Models\Keuangan;
use App\Models\Pembayaran;
use App\Models\Peserta;
use App\Models\Rapor;
use App\Models\RaporTugas;
use App\Models\Sekolah;
use App\Models\User;
use App\Support\DataGrafik;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class DashboardController extends Controller
{
    public function index()
    {
        $user  = auth()->user();
        $bulan = now()->month;
        $tahun = now()->year;

        return match ($user->role) {
            'superadmin', 'admin' => $this->dashboardAdmin($user->role, $bulan, $tahun),
            'admin_cabang'        => $this->dashboardCabang($user, $bulan, $tahun),
            'admin_sekolah'       => $this->dashboardSekolah($user, $bulan, $tahun),
            'bendahara'           => $this->dashboardBendahara($user, $bulan, $tahun),
            'sekretaris'          => $this->dashboardSekretaris($user, $bulan, $tahun),
            'instruktur'          => $this->dashboardInstruktur($user),
            'manajer_inventaris'  => $this->dashboardInventaris($user),
            default               => abort(403),
        };
    }

    /* ==================================================
     | SUPERADMIN & ADMIN (role lama): semua cabang
     |================================================== */
    private function dashboardAdmin(string $role, int $bulan, int $tahun)
    {
        $data = [
            'totalSekolah'    => Sekolah::count(),
            'totalPeserta'    => Peserta::count(),
            'totalInstruktur' => User::where('role', 'instruktur')->count(),
            'totalJadwal'     => Jadwal::count(),
            'pembayaranBelum' => Pembayaran::where('status', 'belum')->count(),
            'pembayaranLunas' => Pembayaran::where('status', 'lunas')->count(),
            ...$this->ringkasanKas(null, $bulan, $tahun),
            'bulan'           => $bulan,
            'tahun'           => $tahun,
            'grafikKas'       => DataGrafik::arusKas(),
            'grafikHadir'     => DataGrafik::kehadiran(),
            'meterBayar'      => DataGrafik::pembayaranBulanIni(),
        ];

        if ($role === 'superadmin') {
            $data['cabangs']        = Cabang::withCount(['sekolahs', 'users', 'jadwals'])->get();
            $data['totalCabang']    = $data['cabangs']->count();
            $data['grafikPerCabang'] = DataGrafik::kasMasukPerCabang();

            return view('dashboard-superadmin', $data);
        }

        return view('dashboard', $data);
    }

    /* ==================================================
     | ADMIN CABANG: hanya cabangnya
     |================================================== */
    private function dashboardCabang(User $user, int $bulan, int $tahun)
    {
        $cabangId = $user->cabang_id;
        $diCabang = fn (Builder $q) => $q->where('cabang_id', $cabangId);

        return view('dashboard-admin-cabang', [
            'totalSekolah'    => Sekolah::where('cabang_id', $cabangId)->count(),
            'totalPeserta'    => Peserta::whereHas('sekolah', $diCabang)->count(),
            'totalInstruktur' => User::where('role', 'instruktur')->where('cabang_id', $cabangId)->count(),
            'totalJadwal'     => Jadwal::where('cabang_id', $cabangId)->count(),
            'pembayaranBelum' => Pembayaran::whereHas('sekolah', $diCabang)->where('status', 'belum')->count(),
            'pembayaranLunas' => Pembayaran::whereHas('sekolah', $diCabang)->where('status', 'lunas')->count(),
            ...$this->ringkasanKas($cabangId, $bulan, $tahun),
            'bulan'           => $bulan,
            'tahun'           => $tahun,
            'cabang'          => $user->cabang,
            'grafikKas'       => DataGrafik::arusKas($cabangId),
            'grafikHadir'     => DataGrafik::kehadiran($cabangId),
            'meterBayar'      => DataGrafik::pembayaranBulanIni($cabangId),
        ]);
    }

    /* ==================================================
     | ADMIN SEKOLAH: hanya sekolahnya
     |================================================== */
    private function dashboardSekolah(User $user, int $bulan, int $tahun)
    {
        $sekolahId = $user->sekolah_id;

        return view('dashboard-admin-sekolah', [
            'rekapAbsensi'    => Absensi::whereHas('jadwal', fn ($q) => $q->where('sekolah_id', $sekolahId))->count(),
            'totalPembayaran' => Pembayaran::where('sekolah_id', $sekolahId)
                ->where('status', 'lunas')->where('bulan', $bulan)->where('tahun', $tahun)->sum('jumlah'),
            ...$this->ringkasanKas(null, $bulan, $tahun, $sekolahId),
            'bulan'           => $bulan,
            'tahun'           => $tahun,
            'grafikHadir'     => DataGrafik::kehadiran(null, $sekolahId),
            'meterBayar'      => DataGrafik::pembayaranBulanIni(null, $sekolahId),
        ]);
    }

    /* ==================================================
     | BENDAHARA: keuangan cabangnya
     |================================================== */
    private function dashboardBendahara(User $user, int $bulan, int $tahun)
    {
        $cabangId = $user->cabang_id;
        $pembayaran = fn () => Pembayaran::query()
            ->when($cabangId, fn ($q) => $q->where(fn ($w) => $w
                ->whereHas('sekolah', fn ($s) => $s->where('cabang_id', $cabangId))
                ->orWhereHas('homePrivate', fn ($h) => $h->where('cabang_id', $cabangId))));

        return view('dashboard-bendahara', [
            'pembayaranBelum' => $pembayaran()->where('status', 'belum')->count(),
            'pembayaranLunas' => $pembayaran()->where('status', 'lunas')->count(),
            ...$this->ringkasanKas($cabangId, $bulan, $tahun),
            'bulan'           => $bulan,
            'tahun'           => $tahun,
            'grafikKas'       => DataGrafik::arusKas($cabangId),
            'meterBayar'      => DataGrafik::pembayaranBulanIni($cabangId),
        ]);
    }

    /* ==================================================
     | SEKRETARIS: jadwal & rapor cabangnya
     |================================================== */
    private function dashboardSekretaris(User $user, int $bulan, int $tahun)
    {
        $cabangId = $user->cabang_id;
        $tugas  = fn () => RaporTugas::query()->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId));
        $rapor  = fn () => Rapor::query()->when($cabangId, fn ($q) => $q->whereHas('tugas', fn ($t) => $t->where('cabang_id', $cabangId)));
        $jadwal = fn () => Jadwal::query()->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId));

        return view('dashboard-sekretaris', [
            'totalTugas'            => $tugas()->count(),
            'tugasPending'          => $tugas()->where('status', 'pending')->count(),
            'tugasInProgress'       => $tugas()->where('status', 'in_progress')->count(),
            'raporMenungguValidasi' => $rapor()->where('status', 'submitted')->count(),
            'raporDisetujui'        => $rapor()->where('status', 'approved')->count(),
            'totalInstruktur'       => User::where('role', 'instruktur')->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))->count(),
            'totalSekolah'          => Sekolah::when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))->count(),
            'totalJadwal'           => $jadwal()->count(),
            'jadwalHariIni'         => $jadwal()->whereDate('tanggal_mulai', Carbon::today())->count(),
            'jadwalMingguIni'       => $jadwal()->whereBetween('tanggal_mulai', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'bulan'                 => $bulan,
            'tahun'                 => $tahun,
            'grafikHadir'           => DataGrafik::kehadiran($cabangId),
            'grafikRapor'           => DataGrafik::statusRapor($cabangId),
        ]);
    }

    /* ==================================================
     | INSTRUKTUR
     |================================================== */
    private function dashboardInstruktur(User $user)
    {
        $today = Carbon::today();

        return view('dashboard-instruktur', [
            'jadwalsHariIni' => $user->jadwals()
                ->whereDate('tanggal_mulai', $today)
                ->with('sekolah')
                ->orderBy('jam_mulai')
                ->get(),
            'jadwalsMingguan' => $user->jadwals()
                ->whereBetween('tanggal_mulai', [$today, $today->copy()->addDays(7)])
                ->with('sekolah')
                ->orderBy('tanggal_mulai')
                ->get(),
            'tugasRapors' => RaporTugas::with(['sekolah', 'semester'])
                ->withCount([
                    'rapors',
                    'rapors as rapors_selesai_count' => fn ($q) => $q->whereIn('status', ['submitted', 'approved']),
                ])
                ->where('instruktur_id', $user->id)
                ->whereIn('status', ['pending', 'in_progress'])
                ->orderBy('deadline')
                ->get(),
        ]);
    }

    /* ==================================================
     | MANAJER INVENTARIS: aset cabangnya
     |================================================== */
    private function dashboardInventaris(User $user)
    {
        $cabangId = $user->cabang_id;
        $aset = fn () => \App\Models\Aset::query()->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId));

        $ringkasan = $aset()
            ->selectRaw('COUNT(*) as item, COALESCE(SUM(jumlah),0) as unit, COALESCE(SUM(total_harga),0) as nilai')
            ->first();

        $perKategori = $aset()
            ->selectRaw('kategori, SUM(total_harga) as nilai')
            ->groupBy('kategori')
            ->orderByDesc('nilai')
            ->get();

        $perKondisi = $aset()
            ->selectRaw('kondisi, SUM(jumlah) as unit')
            ->groupBy('kondisi')
            ->pluck('unit', 'kondisi');

        return view('dashboard-inventaris', [
            'ringkasan'      => $ringkasan,
            'perKondisi'     => $perKondisi,
            'grafikKategori' => [
                'label' => $perKategori->pluck('kategori')->all(),
                'nilai' => $perKategori->pluck('nilai')->map(fn ($v) => (int) $v)->all(),
            ],
            'asetRusak'      => $aset()->where('kondisi', '!=', 'baik')->latest('updated_at')->limit(8)->get(),
        ]);
    }

    /** @return array{uangMasuk: float, uangKeluar: float, saldo: float} */
    private function ringkasanKas(?int $cabangId, int $bulan, int $tahun, ?int $sekolahId = null): array
    {
        $total = Keuangan::query()
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->when($sekolahId, fn ($q) => $q->where('sekolah_id', $sekolahId))
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->selectRaw("SUM(CASE WHEN tipe = 'masuk' THEN jumlah ELSE 0 END) as masuk,
                         SUM(CASE WHEN tipe = 'keluar' THEN jumlah ELSE 0 END) as keluar")
            ->first();

        $masuk  = (float) ($total->masuk ?? 0);
        $keluar = (float) ($total->keluar ?? 0);

        return ['uangMasuk' => $masuk, 'uangKeluar' => $keluar, 'saldo' => $masuk - $keluar];
    }
}
