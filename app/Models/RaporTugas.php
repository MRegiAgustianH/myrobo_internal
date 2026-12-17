<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RaporTugas extends Model
{
    use \App\Models\Concerns\CatatAktivitas;

    protected $table = 'rapor_tugas';

    protected $fillable = [
        'cabang_id',
        'sekolah_id',
        'semester_id',
        'materi_id',
        'instruktur_id',
        'status',
        'deadline',
    ];

    protected $casts = [
        'deadline' => 'date',
    ];

    public function rapors()
    {
        return $this->hasMany(Rapor::class);
    }

    public function sekolah()
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function instruktur()
    {
        return $this->belongsTo(User::class, 'instruktur_id');
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class);
    }

    /** Materi yang dinilai untuk seluruh kelas di penugasan ini. */
    public function materi()
    {
        return $this->belongsTo(Materi::class);
    }

    /** Materi tidak boleh diganti lagi bila sudah ada rapor yang dinilai (kompetensinya bergantung pada materi). */
    public function materiTerkunci(): bool
    {
        return $this->rapors()->where(fn ($q) => $q->where('status', '!=', 'draft')->orWhereHas('nilaiRapors'))->exists();
    }

    public function progress()
    {
        $total = $this->rapors()->count();
        $approved = $this->rapors()->where('status', 'approved')->count();

        return [
            'approved' => $approved,
            'total'    => $total,
        ];
    }
}