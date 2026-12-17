<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RaporSkor extends Model
{
    protected $fillable = ['rapor_id', 'komponen_penilaian_id', 'aspek', 'nama', 'keterangan', 'urutan', 'skor'];

    protected $casts = [
        'skor'   => 'integer',
        'urutan' => 'integer',
    ];

    public function rapor()
    {
        return $this->belongsTo(Rapor::class);
    }
}
