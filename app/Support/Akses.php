<?php

namespace App\Support;

use App\Models\Absensi;
use App\Models\AbsensiInstruktur;
use App\Models\Cabang;
use App\Models\HomePrivate;
use App\Models\Jadwal;
use App\Models\Keuangan;
use App\Models\Pembayaran;
use App\Models\Peserta;
use App\Models\Rapor;
use App\Models\RaporTugas;
use App\Models\Sekolah;
use App\Models\TarifGaji;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu tempat untuk aturan "siapa boleh melihat data milik siapa".
 *
 * - superadmin & admin (role lama) : semua cabang
 * - admin_sekolah                  : hanya sekolahnya sendiri
 * - role lain                      : hanya cabangnya sendiri
 * - instruktur                     : + hanya jadwal / tugas rapor yang ditugaskan kepadanya
 */
final class Akses
{
    public const ROLE_TANPA_BATAS = ['superadmin', 'admin'];

    public static function tanpaBatas(?User $user = null): bool
    {
        $user ??= auth()->user();

        return $user !== null && in_array($user->role, self::ROLE_TANPA_BATAS, true);
    }

    /**
     * cabang_id yang wajib dipakai untuk memfilter query.
     * null = tidak perlu difilter (superadmin/admin tanpa pilihan cabang).
     */
    public static function cabangFilter(mixed $diminta = null): ?int
    {
        $user = auth()->user();

        if (self::tanpaBatas($user)) {
            return $diminta ? (int) $diminta : null;
        }

        return $user->cabang_id;
    }

    /**
     * sekolah_id yang boleh dipakai untuk query dari parameter request.
     * admin_sekolah selalu dikunci ke sekolahnya; role lain ditolak bila memilih sekolah di luar cabangnya.
     */
    public static function sekolahDiminta(mixed $diminta): ?int
    {
        $user = auth()->user();

        if ($user->role === 'admin_sekolah') {
            abort_if($diminta && (int) $diminta !== (int) $user->sekolah_id, 403, 'Anda hanya dapat mengakses data sekolah Anda.');

            return $user->sekolah_id;
        }

        if (! $diminta) {
            return null;
        }

        $sekolah = Sekolah::find($diminta);
        abort_if($sekolah && ! self::bolehPemilik($sekolah->cabang_id, $sekolah->id), 403, 'Sekolah ini bukan milik cabang Anda.');

        return (int) $diminta;
    }

    public static function bolehModel(Model $model): bool
    {
        $pemilik = self::pemilik($model);

        if ($pemilik === null) {
            return true; // data bersama (materi, kompetensi, dll.)
        }

        if (! self::bolehPemilik($pemilik['cabang'], $pemilik['sekolah'])) {
            return false;
        }

        return self::bolehSebagaiInstruktur($model);
    }

    public static function bolehPemilik(?int $cabangId, ?int $sekolahId): bool
    {
        $user = auth()->user();

        if ($user === null) {
            return false;
        }

        if (self::tanpaBatas($user)) {
            return true;
        }

        if ($user->role === 'admin_sekolah') {
            return $sekolahId !== null && (int) $sekolahId === (int) $user->sekolah_id;
        }

        // Data tanpa cabang (belum dipetakan) tidak dikunci; semua data lama dipetakan saat migrasi.
        return $cabangId === null || (int) $cabangId === (int) $user->cabang_id;
    }

    /**
     * @return array{cabang: ?int, sekolah: ?int}|null  null = data tidak terikat cabang
     */
    public static function pemilik(Model $model): ?array
    {
        return match (true) {
            $model instanceof Cabang      => ['cabang' => $model->id, 'sekolah' => null],
            $model instanceof Sekolah     => ['cabang' => $model->cabang_id, 'sekolah' => $model->id],
            $model instanceof HomePrivate => ['cabang' => $model->cabang_id, 'sekolah' => null],
            $model instanceof \App\Models\Aset => ['cabang' => $model->cabang_id, 'sekolah' => null],
            $model instanceof User        => ['cabang' => $model->cabang_id, 'sekolah' => $model->sekolah_id],
            $model instanceof Peserta     => ['cabang' => $model->sekolah?->cabang_id, 'sekolah' => $model->sekolah_id],
            $model instanceof Jadwal,
            $model instanceof Keuangan,
            $model instanceof TarifGaji,
            $model instanceof RaporTugas  => [
                'cabang'  => $model->cabang_id ?? $model->sekolah?->cabang_id,
                'sekolah' => $model->sekolah_id,
            ],
            $model instanceof Rapor       => [
                'cabang'  => $model->tugas?->cabang_id ?? $model->sekolah?->cabang_id,
                'sekolah' => $model->sekolah_id,
            ],
            $model instanceof Pembayaran  => [
                'cabang'  => $model->sekolah?->cabang_id ?? $model->homePrivate?->cabang_id,
                'sekolah' => $model->sekolah_id,
            ],
            $model instanceof Absensi,
            $model instanceof AbsensiInstruktur => $model->jadwal ? self::pemilik($model->jadwal) : null,
            default => null,
        };
    }

    private static function bolehSebagaiInstruktur(Model $model): bool
    {
        $user = auth()->user();

        if ($user->role !== 'instruktur') {
            return true;
        }

        return match (true) {
            $model instanceof Jadwal     => $model->instrukturs()->whereKey($user->id)->exists(),
            $model instanceof RaporTugas => (int) $model->instruktur_id === (int) $user->id,
            $model instanceof Rapor      => (int) $model->tugas?->instruktur_id === (int) $user->id,
            default                      => true,
        };
    }
}
