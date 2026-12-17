<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Peserta extends Model
{
    use \App\Models\Concerns\CatatAktivitas;

    //
    protected $fillable = [
    'sekolah_id',
    'nama',
    'jenis_kelamin',
    'kelas',
    'kontak',
    'status',
];
    public function sekolah()
    {
        return $this->belongsTo(Sekolah::class);
    }
    public function absensis()
    {
        return $this->hasMany(Absensi::class);
    }

    public function rapors()
    {
        return $this->hasMany(Rapor::class, 'peserta_id');
    }

}
