<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AhpComparison extends Model
{
    protected $table = 'ahp_comparisons';

    protected $fillable = [
        'kriteria_row_id',
        'kriteria_col_id',
        'nilai',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'nilai' => 'float',
        ];
    }

    public function kriteriaRow(): BelongsTo
    {
        return $this->belongsTo(Kriteria::class, 'kriteria_row_id');
    }

    public function kriteriaCol(): BelongsTo
    {
        return $this->belongsTo(Kriteria::class, 'kriteria_col_id');
    }
}
