<?php

namespace App\Models\Situs;

/** Event yang akan diadakan. Lomba yang sudah selesai didokumentasikan di Kompetisi. */
class Event extends KontenDaftar
{
    protected $table = 'situs_event';

    protected function casts(): array
    {
        return parent::casts() + ['tanggal_mulai' => 'date', 'tanggal_selesai' => 'date'];
    }

    /** Event masih tampil pada hari terakhirnya, dan hilang keesokan harinya. */
    public function akanDatang(): bool
    {
        return ($this->tanggal_selesai ?? $this->tanggal_mulai)->gte(today());
    }

    /** Mis. "12 Januari 2027" atau "12 sampai 14 Januari 2027"; bulan dan tahun yang sama tidak diulang. */
    public function tanggalTeks(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $mulai = $this->tanggal_mulai->copy()->locale($locale);
        $selesai = $this->tanggal_selesai?->copy()->locale($locale);
        if (! $selesai || $selesai->isSameDay($mulai)) {
            return $mulai->translatedFormat('j F Y');
        }

        $format = match (true) {
            $mulai->isSameMonth($selesai) => 'j',
            $mulai->isSameYear($selesai)  => 'j F',
            default                       => 'j F Y',
        };

        return $mulai->translatedFormat($format) . ' ' . __('situs.event.sampai', [], $locale) . ' ' . $selesai->translatedFormat('j F Y');
    }
}
