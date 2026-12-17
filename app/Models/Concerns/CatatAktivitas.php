<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Mencatat otomatis setiap data dibuat, diubah, atau dihapus ke tabel activity_logs,
 * lengkap dengan nilai sebelum dan sesudah.
 *
 * Model boleh menimpa:
 *  - labelAktivitas(): string            nama data yang mudah dibaca
 *  - perluDicatat(string $aksi): bool    untuk melewati log yang tidak berguna
 */
trait CatatAktivitas
{
    /** [kategori, nama jenis data] per model. */
    private static array $jenisAktivitas = [
        'Absensi'           => ['absensi', 'absensi peserta'],
        'AbsensiInstruktur' => ['absensi', 'absensi instruktur'],
        'Pembayaran'        => ['pembayaran', 'pembayaran'],
        'Keuangan'          => ['keuangan', 'transaksi kas'],
        'TarifGaji'         => ['keuangan', 'tarif gaji'],
        'Jadwal'            => ['jadwal', 'jadwal'],
        'Rapor'             => ['rapor', 'rapor'],
        'RaporTugas'        => ['rapor', 'tugas rapor'],
        'User'              => ['akses', 'user'],
        'ModuleSetting'     => ['akses', 'status modul'],
        'Cabang'            => ['data', 'cabang'],
        'Sekolah'           => ['data', 'sekolah'],
        'Peserta'           => ['data', 'peserta'],
        'HomePrivate'       => ['data', 'peserta home private'],
        'Materi'            => ['data', 'materi'],
        'MateriModul'       => ['data', 'modul materi'],
        'Aset'              => ['inventaris', 'aset'],
        'RaporTemplate'     => ['rapor', 'template rapor'],
        'KomponenPenilaian' => ['rapor', 'komponen penilaian'],
    ];

    private static array $kolomDiabaikan = ['created_at', 'updated_at', 'remember_token', 'email_verified_at'];

    private static array $kolomRahasia = ['password'];

    public static function bootCatatAktivitas(): void
    {
        static::created(fn (Model $m) => $m->tulisAktivitas('dibuat'));
        static::updated(fn (Model $m) => $m->tulisAktivitas('diubah'));
        static::deleted(fn (Model $m) => $m->tulisAktivitas('dihapus'));
    }

    public function labelAktivitas(): string
    {
        foreach (['nama', 'nama_sekolah', 'nama_cabang', 'nama_kegiatan', 'nama_materi', 'judul_modul', 'nama_peserta', 'username', 'module'] as $kolom) {
            if (filled($this->getAttribute($kolom))) {
                return (string) $this->getAttribute($kolom);
            }
        }

        return '#' . $this->getKey();
    }

    public function perluDicatat(string $aksi): bool
    {
        return true;
    }

    protected function tulisAktivitas(string $aksi): void
    {
        if (! $this->perluDicatat($aksi)) {
            return;
        }

        $perubahan = $this->ringkasPerubahan($aksi);

        // Simpan ulang tanpa ada nilai yang berubah: tidak perlu dicatat.
        if ($aksi === 'diubah' && empty($perubahan)) {
            return;
        }

        [$kategori, $jenis] = self::$jenisAktivitas[class_basename($this)] ?? ['data', strtolower(class_basename($this))];

        $kata = ['dibuat' => 'Menambah', 'diubah' => 'Mengubah', 'dihapus' => 'Menghapus'][$aksi];

        ActivityLog::catat(
            kategori: $kategori,
            aksi: $aksi,
            deskripsi: "{$kata} {$jenis}: {$this->labelAktivitas()}",
            subject: $this,
            perubahan: $perubahan,
        );
    }

    /** @return array<string, array{dari: mixed, ke: mixed}> */
    private function ringkasPerubahan(string $aksi): array
    {
        $kolom = match ($aksi) {
            'dibuat'  => array_keys($this->getAttributes()),
            'diubah'  => array_keys($this->getChanges()),
            'dihapus' => array_keys($this->getOriginal()),
        };

        $hasil = [];

        foreach ($kolom as $nama) {
            if (in_array($nama, self::$kolomDiabaikan, true) || $nama === $this->getKeyName()) {
                continue;
            }

            if (in_array($nama, self::$kolomRahasia, true) || in_array($nama, $this->getHidden(), true)) {
                // nilai rahasia tidak pernah disimpan, hanya fakta bahwa ia berubah
                $hasil[$nama] = [
                    'dari' => $aksi === 'dibuat' ? null : '••••',
                    'ke'   => $aksi === 'dihapus' ? null : '•••• (baru)',
                ];
                continue;
            }

            $dari = $aksi === 'dibuat' ? null : $this->getRawOriginal($nama);
            $ke   = $aksi === 'dihapus' ? null : $this->getAttributes()[$nama] ?? null;

            if ($aksi !== 'diubah' && $dari === null && $ke === null) {
                continue;
            }

            $hasil[$nama] = ['dari' => $dari, 'ke' => $ke];
        }

        return $hasil;
    }
}
