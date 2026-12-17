<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengaturan tampilan rapor PDF per cabang dan per materi.
 * Urutan pemakaian: cabang+materi → cabang (semua materi) → materi (semua cabang) → bawaan
 * (keduanya NULL) → nilai BAWAAN di bawah.
 */
class RaporTemplate extends Model
{
    use \App\Models\Concerns\CatatAktivitas;

    /** Tampilan bawaan = contoh format rapor penilaian (skor) yang baru. */
    public const BAWAAN = [
        'judul'                  => 'PENILAIAN EKSTRAKURIKULER ROBOTICS',
        'subjudul'               => null,
        'warna'                  => '#d9d9d9',
        'logo_kanan'             => null,
        'tampilkan_logo_sekolah' => true,
        'tampilkan_watermark'    => true,
        'tampilkan_predikat'     => true,
        'nama_ekstrakurikuler'   => 'Robotik',
        'label_level'            => 'Level',
        'label_aspek_teknis'     => 'ASPEK TEKNIS (HARD SKILLS)',
        'label_aspek_karakter'   => 'ASPEK KARAKTER (SOFT SKILLS)',
        'label_hasil'            => 'HASIL AKHIR',
        // label rapor format lama (kompetensi)
        'label_materi'           => 'Materi yang diajarkan',
        'label_kemampuan'        => 'Kemampuan Siswa',
        'label_kesimpulan'       => 'Catatan Instruktur',
        // contoh format baru tidak memakai tanda tangan; tampil bila nama diisi
        'kota'                   => null,
        'jabatan_penandatangan'  => null,
        'nama_penandatangan'     => null,
        'ttd'                    => null,
        'ukuran_kertas'          => 'A4',
        'catatan_kaki'           => null,
    ];

    /** Logo kanan selama belum ada unggahan. Tanda tangan tidak punya bawaan: hanya yang diunggah. */
    public const LOGO_BAWAAN = 'images/applogo.png';

    /** Robot MyRobo pucat (PNG transparan) di latar halaman rapor. */
    public const WATERMARK = 'images/watermark-rapor.png';

    /** [lebar, tinggi] dalam point (1 mm = 2.8346 pt) untuk dompdf */
    public const KERTAS = [
        'F4' => [0, 0, 595.28, 935.43],   // 210 × 330 mm
        'A4' => [0, 0, 595.28, 841.89],   // 210 × 297 mm
    ];

    protected $fillable = [
        'cabang_id', 'materi_id', 'nama_ekstrakurikuler', 'judul', 'subjudul', 'warna', 'logo_kanan', 'tampilkan_logo_sekolah',
        'tampilkan_watermark', 'tampilkan_predikat', 'label_level', 'label_aspek_teknis', 'label_aspek_karakter', 'label_hasil',
        'label_materi', 'label_kemampuan', 'label_kesimpulan',
        'kota', 'jabatan_penandatangan', 'nama_penandatangan', 'ttd',
        'ukuran_kertas', 'catatan_kaki',
    ];

    protected $casts = [
        'tampilkan_logo_sekolah' => 'boolean',
        'tampilkan_watermark'    => 'boolean',
        'tampilkan_predikat'     => 'boolean',
    ];

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class);
    }

    public function materi(): BelongsTo
    {
        return $this->belongsTo(Materi::class);
    }

    /** Template yang berlaku untuk cabang & materi ini (tidak pernah null). */
    public static function untuk(?int $cabangId, ?int $materiId = null): self
    {
        $calon = [[$cabangId, $materiId], [$cabangId, null], [null, $materiId], [null, null]];

        foreach (array_unique($calon, SORT_REGULAR) as [$c, $m]) {
            $t = static::query()
                ->when($c, fn ($q) => $q->where('cabang_id', $c), fn ($q) => $q->whereNull('cabang_id'))
                ->when($m, fn ($q) => $q->where('materi_id', $m), fn ($q) => $q->whereNull('materi_id'))
                ->first();
            if ($t) {
                return $t;
            }
        }

        return new static(self::BAWAAN);
    }

    /** Dipertahankan untuk pemanggil lama. */
    public static function untukCabang(?int $cabangId): self
    {
        return static::untuk($cabangId);
    }

    /** Template yang dipakai untuk mencetak rapor ini: cabang dari penugasan, materi dari rapor/penugasan. */
    public static function untukRapor(Rapor $rapor): self
    {
        return static::untuk(
            $rapor->tugas?->cabang_id ?? $rapor->sekolah?->cabang_id,
            $rapor->materi_id ?? $rapor->tugas?->materi_id,
        );
    }

    /** Path file lokal untuk <img> di dompdf (tidak bergantung pada symlink public/storage). */
    public function pathWatermark(): ?string
    {
        return $this->tampilkan_watermark ? $this->fileAtauBawaan(null, self::WATERMARK) : null;
    }

    public function pathLogoKanan(): ?string
    {
        return $this->fileAtauBawaan($this->logo_kanan, self::LOGO_BAWAAN);
    }

    public function pathTtd(): ?string
    {
        return $this->fileAtauBawaan($this->ttd, null);
    }

    private function fileAtauBawaan(?string $path, ?string $bawaan): ?string
    {
        if ($path && is_file($lokal = storage_path('app/public/' . $path))) {
            return $lokal;
        }

        return $bawaan && is_file(public_path($bawaan)) ? public_path($bawaan) : null;
    }

    /** Teks hitam di header berwarna terang, putih di header gelap. */
    public function warnaTeksHeader(): string
    {
        [$r, $g, $b] = sscanf($this->warna ?: '#d9d9d9', '#%02x%02x%02x');

        return (0.299 * $r + 0.587 * $g + 0.114 * $b) > 150 ? '#111111' : '#ffffff';
    }

    public function labelAktivitas(): string
    {
        return ($this->cabang?->nama_cabang ? "cabang {$this->cabang->nama_cabang}" : 'semua cabang')
            . ($this->materi?->nama_materi ? ", materi {$this->materi->nama_materi}" : '');
    }

    /**
     * Tahun ajaran dari tanggal: Juli–Desember = TA tahun/tahun+1, Januari–Juni = TA tahun-1/tahun.
     * (Dulu selalu "tahun ini – tahun depan", salah untuk rapor yang dicetak Januari–Juni.)
     */
    public static function tahunAjaran(\DateTimeInterface $tanggal): string
    {
        $tahun = (int) $tanggal->format('Y');
        $awal = (int) $tanggal->format('n') >= 7 ? $tahun : $tahun - 1;

        return $awal . ' – ' . ($awal + 1);
    }
}
