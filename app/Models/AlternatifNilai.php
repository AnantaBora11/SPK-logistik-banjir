<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlternatifNilai extends Model
{
    protected $table = 'alternatif_nilais';

    protected $fillable = [
        'alternatif_id',
        'kriteria_id',
        'nilai_mentah',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'nilai_mentah' => 'float',
        ];
    }

    public function alternatif(): BelongsTo
    {
        return $this->belongsTo(Alternatif::class, 'alternatif_id');
    }

    public function kriteria(): BelongsTo
    {
        return $this->belongsTo(Kriteria::class, 'kriteria_id');
    }
}
