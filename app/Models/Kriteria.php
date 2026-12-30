<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kriteria extends Model
{
    protected $table = 'kriterias';

    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
        'sifat',
        'satuan',
        'bobot_evn',
        'bobot_manual',
        'regulasi_acuan',
        'urutan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'bobot_evn' => 'float',
            'bobot_manual' => 'float',
            'urutan' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function subKriterias(): HasMany
    {
        return $this->hasMany(SubKriteria::class, 'kriteria_id')->orderBy('nilai_skala');
    }

    public function rowComparisons(): HasMany
    {
        return $this->hasMany(AhpComparison::class, 'kriteria_row_id');
    }

    public function colComparisons(): HasMany
    {
        return $this->hasMany(AhpComparison::class, 'kriteria_col_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('urutan')->orderBy('id');
    }

    public function scopeTerurut(Builder $query): Builder
    {
        return $query->orderBy('urutan')->orderBy('id');
    }

    public function getBobotAktif(): float
    {
        return (float) $this->bobot_evn;
    }

    public function getLabelSifatAttribute(): string
    {
        return $this->sifat === 'benefit' ? 'Benefit (Max)' : 'Cost (Min)';
    }
}
