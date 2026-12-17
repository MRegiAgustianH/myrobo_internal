<?php

namespace App\Http\Controllers;

use App\Models\Keuangan;
use App\Models\Cabang;
use App\Models\User;
use App\Models\AbsensiInstruktur;
use App\Models\HomePrivate;
use App\Models\Sekolah;
use App\Models\TarifGaji;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KeuanganController extends Controller
{
    /*
    |==================================================
    | LIST PENGELUARAN
    |==================================================
    */
    public function index()
    {
        $user = auth()->user();

        $query = Keuangan::where('tipe', 'keluar')
            ->orderBy('tanggal', 'desc');

        if ($user->role === 'admin_sekolah') {
            $query->where('sekolah_id', $user->sekolah_id);
        }

        if ($user->role === 'admin_cabang') {
            $query->where('cabang_id', $user->cabang_id);
        } elseif ($user->role === 'superadmin' && request('cabang_id')) {
            $query->where('cabang_id', request('cabang_id'));
        }

        $pengeluarans = $query->paginate(15);
        $cabangs = Cabang::orderBy('nama_cabang')->get();

        return view('keuangan.index', compact('pengeluarans', 'cabangs'));
    }

    /*
    |==================================================
    | TAMBAH PENGELUARAN MANUAL
    |==================================================
    */
    public function create()
    {
        return view('keuangan.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'tanggal'   => 'required|date',
            'tipe'      => 'required|in:masuk,keluar',
            'kategori'  => 'required|string',
            'jumlah'    => 'required|numeric|min:0',
            'cabang_id' => 'nullable|exists:cabangs,id',
            'sekolah_id'=> 'nullable|exists:sekolahs,id',
        ]);

        $user = auth()->user();
        $cabangId = $request->cabang_id;
        
        if ($user->role === 'admin_cabang' || $user->role === 'bendahara' || $user->role === 'sekretaris') {
            $cabangId = $user->cabang_id;
        }

        Keuangan::create([
            'cabang_id'  => $cabangId ?? $user->cabang_id,
            'tanggal'    => $request->tanggal,
            'tipe'       => $request->tipe,
            'kategori'   => $request->kategori,
            'deskripsi'  => $request->deskripsi,
            'jumlah'     => $request->jumlah,
            'sekolah_id' => $request->sekolah_id,
        ]);

        $msg = $request->tipe === 'masuk' ? 'Pemasukan / Saldo awal berhasil disimpan.' : 'Pengeluaran berhasil ditambahkan.';

        return back()->with('success', $msg);
    }

    /*
    |==================================================
    | EDIT & UPDATE
    |==================================================
    */
    public function edit(Keuangan $keuangan)
    {
        return view('keuangan.edit', compact('keuangan'));
    }

    public function update(Request $request, Keuangan $keuangan)
    {
        $request->validate([
            'tanggal'  => 'required|date',
            'kategori' => 'required|string',
            'jumlah'   => 'required|numeric|min:0',
        ]);

        $keuangan->update([
            'cabang_id'  => $request->cabang_id ?? $keuangan->cabang_id,
            'tanggal'    => $request->tanggal,
            'tipe'       => $request->tipe ?? $keuangan->tipe,
            'kategori'   => $request->kategori,
            'deskripsi'  => $request->deskripsi,
            'jumlah'     => $request->jumlah,
            'sekolah_id' => $request->sekolah_id ?? $keuangan->sekolah_id,
        ]);

        return redirect()
            ->route('keuangan.index')
            ->with('success', 'Pengeluaran berhasil diperbarui');
    }

    /*
    |==================================================
    | HAPUS
    |==================================================
    */
    public function destroy(Keuangan $keuangan)
    {
        $keuangan->delete();

        return back()->with('success', 'Pengeluaran berhasil dihapus');
    }

    /*
    |==================================================
    | HALAMAN GAJI INSTRUKTUR
    |==================================================
    */

    public function gajiInstruktur(Request $request)
    {
        $bulan = $request->bulan ?? now()->month;
        $tahun = $request->tahun ?? now()->year;

        $periode = sprintf('%04d-%02d', $tahun, $bulan);

        $user = auth()->user();

        // ===============================
        // INSTRUKTUR (hanya cabang sendiri, kecuali superadmin/admin)
        // ===============================
        $cabangId = \App\Support\Akses::cabangFilter($request->cabang_id);

        $instrukturs = User::where('role', 'instruktur')
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->orderBy('name')
            ->get()
            ->map(function ($instruktur) use ($bulan, $tahun) {
                $gaji = \App\Support\HitungGaji::untuk($instruktur, (int) $bulan, (int) $tahun);

                $instruktur->total_hadir = $gaji['total_hadir'];
                $instruktur->total_gaji  = $gaji['total_gaji'];
                $instruktur->tarif_valid = $gaji['tarif_valid'];
                $instruktur->rincian     = $gaji['rincian'];
                $instruktur->tanpa_tarif = $gaji['tanpa_tarif'];

                return $instruktur;
            });


        // ===============================
        // CEK SUDAH DIBAYAR
        // ===============================
        $sudahDibayarIds = Keuangan::where([
                'tipe'        => 'keluar',
                'kategori'    => 'Gaji Instruktur',
                'periode'     => $periode,
                'sumber_type' => User::class,
            ])
            ->pluck('sumber_id')
            ->toArray();

        // ===============================
        // DATA UNTUK MODAL SET GAJI
        // ===============================
        // superadmin/admin -> semua cabang; admin cabang -> hanya cabangnya
        $sekolahs = Sekolah::orderBy('nama_sekolah')
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->get();
        $homePrivates = HomePrivate::orderBy('nama_peserta')
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->get();

        // ===============================
        // MAP TARIF (AUTO LOAD KE MODAL)
        // ===============================
        $tarifMap = TarifGaji::query()
            ->when($cabangId, fn ($q) => $q->where(fn ($w) => $w->where('cabang_id', $cabangId)->orWhereNull('cabang_id')))
            ->get()
            ->keyBy(fn ($t) =>
                $t->jenis_jadwal.'-'.$t->sekolah_id.'-'.$t->home_private_id
            );

        // Tombol "Set Gaji" untuk yang berhak mengatur tarif (sebelumnya hanya role "admin" lama)
        $bolehSetTarif = in_array($user->role, ['superadmin', 'admin', 'admin_cabang'], true)
            && user_can('tarif-gaji', 'create');

        return view('keuangan.gaji-instruktur', compact(
            'instrukturs',
            'bulan',
            'tahun',
            'periode',
            'sudahDibayarIds',
            'sekolahs',
            'homePrivates',
            'tarifMap',
            'bolehSetTarif'
        ));
    }


    /*
    |==================================================
    | BAYAR GAJI INSTRUKTUR (ANTI DOUBLE)
    |==================================================
    */
    public function bayarGajiInstruktur(Request $request)
    {
        $request->validate([
            'instruktur_id' => 'required|exists:users,id',
            'bulan'         => 'required|numeric|min:1|max:12',
            'tahun'         => 'required|numeric|min:2000',
        ]);

        $periode = sprintf('%04d-%02d', $request->tahun, $request->bulan);

        $instruktur = User::where('role', 'instruktur')->findOrFail($request->instruktur_id);
        abort_unless(\App\Support\Akses::bolehModel($instruktur), 403, 'Instruktur ini bukan dari cabang Anda.');

        $hasil = DB::transaction(function () use ($instruktur, $request, $periode) {
            // Kunci baris instruktur: klik ganda / dua admin bersamaan menunggu di sini,
            // lalu cek "sudah dibayar" dijalankan ulang setelah giliran mereka tiba.
            User::whereKey($instruktur->id)->lockForUpdate()->first();

            $sudahDibayar = Keuangan::where([
                'tipe'        => 'keluar',
                'kategori'    => 'Gaji Instruktur',
                'sumber_id'   => $instruktur->id,
                'sumber_type' => User::class,
                'periode'     => $periode,
            ])->exists();

            if ($sudahDibayar) {
                return 'Gaji instruktur untuk periode ini sudah dibayarkan.';
            }

            $gaji = \App\Support\HitungGaji::untuk($instruktur, (int) $request->bulan, (int) $request->tahun);

            if (! $gaji['tarif_valid']) {
                return 'Ada sesi yang tarifnya belum diatur. Atur tarif dulu sebelum membayar.';
            }
            if ($gaji['total_gaji'] <= 0) {
                return 'Tidak ada sesi yang perlu dibayar pada periode ini.';
            }

            Keuangan::create([
                'cabang_id'   => $instruktur->cabang_id,
                'tanggal'     => now(),
                'tipe'        => 'keluar',
                'kategori'    => 'Gaji Instruktur',
                'periode'     => $periode,
                'deskripsi'   => "Gaji {$instruktur->name}: {$gaji['total_hadir']} pertemuan ({$periode})"
                    . ($gaji['sesi_dibagi'] ? ", {$gaji['sesi_dibagi']} sesi dibagi rata" : ''),
                'jumlah'      => $gaji['total_gaji'],
                'sumber_id'   => $instruktur->id,
                'sumber_type' => User::class,
            ]);

            return null;
        });

        if ($hasil !== null) {
            return back()->with('error', $hasil);
        }

        return back()->with('success', 'Gaji instruktur berhasil dibayarkan');
    }
    /*
    |==================================================
    | CASHFLOW (ARUS KAS MASUK & KELUAR)
    |==================================================
    */
    public function cashflow(Request $request)
    {
        $user = auth()->user();
        $bulan = $request->bulan ?? now()->month;
        $tahun = $request->tahun ?? now()->year;

        $cabangs = Cabang::orderBy('nama_cabang')->get();
        $cabangId = null;

        if ($user->role === 'superadmin') {
            $cabangId = $request->cabang_id;
        } elseif (in_array($user->role, ['admin_cabang', 'bendahara', 'sekretaris'])) {
            $cabangId = $user->cabang_id;
        }

        // Base Query untuk total saldo & hitungan page ini
        $queryBase = Keuangan::query()
            ->when($cabangId, fn($q) => $q->where('cabang_id', $cabangId));

        // Hitung total saldo secara keseluruhan (all time)
        $totalMasukAll = (clone $queryBase)->where('tipe', 'masuk')->sum('jumlah');
        $totalKeluarAll = (clone $queryBase)->where('tipe', 'keluar')->sum('jumlah');
        $saldoAll = $totalMasukAll - $totalKeluarAll;

        // Query transaksi untuk bulan & tahun terpilih
        $query = Keuangan::with('sekolah')
            ->when($cabangId, fn($q) => $q->where('cabang_id', $cabangId))
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc');

        $transaksis = $query->paginate(15)->withQueryString();

        // Hitung total rekap bulanan
        $queryBulan = Keuangan::when($cabangId, fn($q) => $q->where('cabang_id', $cabangId))
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun);

        $totalMasukBulan = (clone $queryBulan)->where('tipe', 'masuk')->sum('jumlah');
        $totalKeluarBulan = (clone $queryBulan)->where('tipe', 'keluar')->sum('jumlah');
        $saldoBulan = $totalMasukBulan - $totalKeluarBulan;

        // Breakdown pemasukan per kategori (bulan ini)
        $masukDetail = (clone $queryBulan)
            ->where('tipe', 'masuk')
            ->selectRaw('kategori, SUM(jumlah) as total')
            ->groupBy('kategori')
            ->pluck('total', 'kategori')
            ->toArray();

        // Breakdown pengeluaran per kategori (bulan ini)
        $keluarDetail = (clone $queryBulan)
            ->where('tipe', 'keluar')
            ->selectRaw('kategori, SUM(jumlah) as total')
            ->groupBy('kategori')
            ->pluck('total', 'kategori')
            ->toArray();

        return view('keuangan.cashflow', compact(
            'transaksis', 'cabangs', 'cabangId', 'bulan', 'tahun',
            'totalMasukAll', 'totalKeluarAll', 'saldoAll',
            'totalMasukBulan', 'totalKeluarBulan', 'saldoBulan',
            'masukDetail', 'keluarDetail'
        ));
    }
}