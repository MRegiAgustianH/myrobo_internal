<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    use \App\Models\Concerns\CatatAktivitas;

    protected $fillable = [
        'jadwal_id',
        'peserta_id',
        'home_private_id',
        'tanggal',
        'status',
        'keterangan',
        'diisi_oleh',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    // ===============================
    // RELATIONS
    // ===============================

    public function jadwal()
    {
        return $this->belongsTo(Jadwal::class);
    }

    /** Instruktur / admin yang terakhir mengisi baris ini. */
    public function pengisi()
    {
        return $this->belongsTo(User::class, 'diisi_oleh');
    }

    // ABSENSI SEKOLAH
    public function peserta()
    {
        return $this->belongsTo(Peserta::class);
    }

    // ABSENSI HOME PRIVATE
    public function homePrivate()
    {
        return $this->belongsTo(HomePrivate::class);
    }

    // ===============================
    // HELPERS (OPTIONAL TAPI RAPI)
    // ===============================

    public function isSekolah(): bool
    {
        return !is_null($this->peserta_id);
    }

    public function isHomePrivate()
    {
        return !is_null($this->home_private_id);
    }

    public function scopeTanggal($query, $tanggal)
    {
        return $query->whereDate('tanggal', $tanggal);
    }

    public function isHadir(): bool
    {
        return $this->status === 'hadir';
    }



    public function labelAktivitas(): string
    {
        $nama = $this->peserta?->nama ?? $this->homePrivate?->nama_peserta ?? 'peserta #' . ($this->peserta_id ?? $this->home_private_id);

        return $nama . ', ' . optional($this->tanggal)->format('d/m/Y') . ' (' . $this->status . ')';
    }
}
