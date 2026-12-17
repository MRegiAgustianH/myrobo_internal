<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\AbsensiInstruktur;
use App\Models\HomePrivate;
use App\Models\Jadwal;
use App\Models\Peserta;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Absensi peserta yang disimpan per klik, untuk jadwal yang diajar beberapa instruktur sekaligus.
 *
 * - Setiap perubahan hanya menyentuh SATU peserta dan HANYA kolom yang dikirim,
 *   jadi dua instruktur yang mengisi bersamaan tidak saling menimpa.
 * - Halaman menarik keadaan terbaru tiap beberapa detik (polling); tidak butuh server WebSocket,
 *   jadi tetap jalan di shared hosting.
 * - Peserta yang belum dicentang tetap "belum diisi", tidak otomatis alfa.
 */
class AbsensiLangsungController extends Controller
{
    /** Berapa detik seseorang dianggap masih membuka halaman setelah polling terakhirnya. */
    private const AKTIF_DETIK = 20;

    public function data(Jadwal $jadwal): JsonResponse
    {
        $this->catatPembuka($jadwal);

        return response()->json($this->keadaan($jadwal));
    }

    public function simpan(Request $request, Jadwal $jadwal): JsonResponse
    {
        abort_unless($this->bolehMengisi($jadwal), 403, self::alasanTerkunci($jadwal));

        $data = $request->validate([
            'id'         => 'required|integer',
            'status'     => 'sometimes|nullable|in:hadir,izin,sakit,alfa',
            'keterangan' => 'sometimes|nullable|string|max:255',
        ]);

        $kolomId = $this->kolomId($jadwal);
        abort_unless(in_array((int) $data['id'], $this->idPesertaSah($jadwal), true), 422, 'Peserta ini tidak terdaftar di jadwal ini.');

        $kunci = ['jadwal_id' => $jadwal->id, $kolomId => (int) $data['id'], 'tanggal' => $jadwal->tanggal_mulai];

        $absensi = DB::transaction(function () use ($data, $kunci) {
            // status dikosongkan = batal mengisi (mis. salah klik)
            if (array_key_exists('status', $data) && $data['status'] === null) {
                Absensi::where($kunci)->lockForUpdate()->get()->each->delete();

                return null;
            }

            $absensi = Absensi::where($kunci)->lockForUpdate()->first();

            if (! $absensi && ! array_key_exists('status', $data)) {
                abort(422, 'Pilih status kehadiran dulu sebelum mengisi keterangan.');
            }

            // hanya kolom yang dikirim yang diubah: status dari instruktur A tidak menimpa keterangan dari B
            $isian = array_intersect_key($data, array_flip(['status', 'keterangan']));
            $isian['diisi_oleh'] = auth()->id();

            if ($absensi) {
                $absensi->update($isian);

                return $absensi;
            }

            // unique index (jadwal, tanggal, peserta) + createOrFirst menjaga dari dua insert bersamaan;
            // bila instruktur lain lebih dulu membuat barisnya, isian kita diterapkan di atasnya.
            $absensi = Absensi::query()->createOrFirst($kunci, $isian + ['keterangan' => null]);
            if (! $absensi->wasRecentlyCreated) {
                $absensi->update($isian);
            }

            return $absensi;
        }, attempts: 3); // ulangi otomatis bila MySQL mendeteksi deadlock antar dua penyimpanan bersamaan

        return response()->json([
            'baris' => $absensi ? $this->baris($absensi->fresh('pengisi')) : ['id' => (int) $data['id'], 'status' => null],
        ]);
    }

    /** Tandai semua peserta yang belum diisi sebagai alfa (aksi sadar di akhir sesi). */
    public function tandaiSisaAlfa(Jadwal $jadwal): JsonResponse
    {
        abort_unless($this->bolehMengisi($jadwal), 403, self::alasanTerkunci($jadwal));

        $kolomId = $this->kolomId($jadwal);
        $sudah = Absensi::where('jadwal_id', $jadwal->id)->whereDate('tanggal', $jadwal->tanggal_mulai)->pluck($kolomId)->all();
        $sisa = array_diff($this->idPesertaSah($jadwal), $sudah);

        foreach ($sisa as $id) {
            Absensi::query()->createOrFirst(
                ['jadwal_id' => $jadwal->id, $kolomId => $id, 'tanggal' => $jadwal->tanggal_mulai],
                ['status' => 'alfa', 'diisi_oleh' => auth()->id()],
            );
        }

        return response()->json(['jumlah' => count($sisa)] + $this->keadaan($jadwal));
    }

    // ------------------------------------------------------------------

    private function keadaan(Jadwal $jadwal): array
    {
        $kolomId = $this->kolomId($jadwal);

        $baris = Absensi::with('pengisi:id,name')
            ->where('jadwal_id', $jadwal->id)
            ->whereDate('tanggal', $jadwal->tanggal_mulai)
            ->whereNotNull($kolomId)
            ->get()
            ->map(fn (Absensi $a) => $this->baris($a))
            ->values();

        $hadirInstruktur = AbsensiInstruktur::where('jadwal_id', $jadwal->id)
            ->whereDate('tanggal', $jadwal->tanggal_mulai)
            ->pluck('status', 'instruktur_id');

        return [
            'baris'      => $baris,
            'instruktur' => $jadwal->instrukturs()->orderBy('name')->get(['users.id', 'users.name'])
                ->map(fn (User $u) => [
                    'id'     => $u->id,
                    'nama'   => $u->name,
                    'status' => $hadirInstruktur[$u->id] ?? null,
                    'saya'   => $u->id === auth()->id(),
                ])->values(),
            'pembuka'    => $this->pembukaLain($jadwal),
            'boleh'      => $this->bolehMengisi($jadwal),
            'alasan'     => $this->bolehMengisi($jadwal) ? null : self::alasanTerkunci($jadwal),
            'waktu'      => now()->format('H.i.s'),
        ];
    }

    private function baris(Absensi $a): array
    {
        return [
            'id'         => (int) ($a->peserta_id ?? $a->home_private_id),
            'status'     => $a->status,
            'keterangan' => $a->keterangan,
            'oleh'       => $a->pengisi?->name,
            'jam'        => $a->updated_at?->timezone(config('app.timezone'))->format('H.i'),
        ];
    }

    private function kolomId(Jadwal $jadwal): string
    {
        return $jadwal->jenis_jadwal === 'sekolah' ? 'peserta_id' : 'home_private_id';
    }

    /** @return int[] */
    private function idPesertaSah(Jadwal $jadwal): array
    {
        $ids = $jadwal->jenis_jadwal === 'sekolah'
            ? Peserta::where('sekolah_id', $jadwal->sekolah_id)->where('status', 'aktif')->pluck('id')
            : HomePrivate::where('id', $jadwal->home_private_id)->pluck('id');

        return $ids->map(fn ($id) => (int) $id)->all();
    }

    private function bolehMengisi(Jadwal $jadwal): bool
    {
        if (! user_can('absensi', 'create')) {
            return false;
        }

        // instruktur hanya saat jam pelajaran; admin boleh kapan saja untuk koreksi
        return auth()->user()->role !== 'instruktur' || $jadwal->isDalamJamAbsensi();
    }

    /** Pesan yang ditampilkan saat bagian absensi peserta terkunci (juga dipakai view). */
    public static function alasanTerkunci(Jadwal $jadwal): string
    {
        if (! user_can('absensi', 'create')) {
            return 'Role Anda belum diberi izin mengisi absensi peserta. Minta superadmin mengaktifkan di menu Hak Akses (Absensi → Tambah).';
        }

        return 'Absensi peserta hanya bisa diisi instruktur saat jam pelajaran berlangsung ('
            . substr((string) $jadwal->jam_mulai, 0, 5) . '–' . substr((string) $jadwal->jam_selesai, 0, 5)
            . '). Di luar itu, koreksi dilakukan oleh admin.';
    }

    /** Tanda "sedang membuka halaman" yang kedaluwarsa sendiri. */
    private function catatPembuka(Jadwal $jadwal): void
    {
        $kunci = "absensi-pembuka:{$jadwal->id}";
        $daftar = Cache::get($kunci, []);
        $daftar[auth()->id()] = ['nama' => auth()->user()->name, 'waktu' => now()->timestamp];
        Cache::put($kunci, $daftar, now()->addHours(2));
    }

    /** @return string[] nama orang lain yang sedang membuka halaman yang sama */
    private function pembukaLain(Jadwal $jadwal): array
    {
        $batas = now()->timestamp - self::AKTIF_DETIK;

        return collect(Cache::get("absensi-pembuka:{$jadwal->id}", []))
            ->filter(fn ($p, $id) => $id !== auth()->id() && $p['waktu'] >= $batas)
            ->pluck('nama')
            ->values()
            ->all();
    }
}
