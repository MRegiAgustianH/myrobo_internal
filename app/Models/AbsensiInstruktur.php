<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AbsensiInstruktur extends Model
{
    use \App\Models\Concerns\CatatAktivitas;

    protected $fillable = [
        'jadwal_id',
        'instruktur_id',
        'tanggal',
        'status',
        'keterangan',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function instruktur()
    {
        return $this->belongsTo(User::class, 'instruktur_id');
    }

    public function jadwal()
    {
        return $this->belongsTo(Jadwal::class);
    }

    public function labelAktivitas(): string
    {
        return ($this->instruktur?->name ?? 'instruktur #' . $this->instruktur_id)
            . ', ' . optional($this->tanggal)->format('d/m/Y') . ' (' . $this->status . ')';
    }
}
