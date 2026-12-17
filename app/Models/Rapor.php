<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rapor extends Model
{
    use \App\Models\Concerns\CatatAktivitas;

    protected $fillable = [
        'rapor_tugas_id',
        'sekolah_id',
        'peserta_id',
        'semester_id',
        'materi_id',
        'materi',
        'nilai_akhir',
        'catatan_revisi',
        'kesimpulan',
        'status',
    ];

    /** Format baru: skor 0–100 per komponen. Format lama: C/B/SB per indikator kompetensi. */
    public const FORMAT_SKOR = 'skor';
    public const FORMAT_KOMPETENSI = 'kompetensi';

    protected $attributes = [
        'format' => self::FORMAT_SKOR,
    ];

    protected $casts = [
        'nilai_angka' => 'float',
    ];

    public function skors()
    {
        return $this->hasMany(RaporSkor::class);
    }

    public function formatLama(): bool
    {
        return $this->format === self::FORMAT_KOMPETENSI;
    }

    public function tugas()
    {
        return $this->belongsTo(RaporTugas::class, 'rapor_tugas_id');
    }

    public function sekolah()
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }
    public function nilai()
    {
    return $this->hasMany(NilaiRapor::class);
    }

    public function nilaiRapors()
    {
        return $this->hasMany(NilaiRapor::class);
    }   

    public function peserta()
    {
        return $this->belongsTo(Peserta::class, 'peserta_id');
    }

    public function materiRef()
    {
        return $this->belongsTo(Materi::class, 'materi_id');
    }


    

}

