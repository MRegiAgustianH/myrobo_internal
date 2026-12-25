<?php

namespace App\Models\Situs;

use App\Models\Concerns\Dwibahasa;
use App\Models\Concerns\HapusCacheSitus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KompetisiFoto extends Model
{
    use Dwibahasa, HapusCacheSitus;

    protected $table = 'situs_kompetisi_foto';

    protected $guarded = ['id'];

    public function kompetisi(): BelongsTo
    {
        return $this->belongsTo(Kompetisi::class, 'kompetisi_id');
    }
}
