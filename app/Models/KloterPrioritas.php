<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class KloterPrioritas extends Model
{
    protected $table = 'kloter_prioritas';

    protected $fillable = [
        'urutan',
        'kode',
        'nama',
        'batas_bawah',
        'batas_atas',
        'warna',
        'rekomendasi_aksi',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'batas_bawah' => 'float',
            'batas_atas' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function scopeTerurut(Builder $query): Builder
    {
        return $query->orderBy('urutan')->orderByDesc('batas_bawah');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('urutan')->orderByDesc('batas_bawah');
    }

    public function matchesScorePercent(float $scorePercent): bool
    {
        $minOk = $scorePercent >= $this->batas_bawah;
        if ($this->batas_atas === null || $this->batas_atas >= 100.0) {
            return $minOk;
        }

        return $minOk && $scorePercent < $this->batas_atas;
    }

    public function getRentangSkorAttribute(): string
    {
        $fmt = static fn (float $v): string => rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',') . '%';

        if ($this->batas_atas === null || $this->batas_atas >= 100.0) {
            return 'Ki ≥ ' . $fmt($this->batas_bawah);
        }

        if ($this->batas_bawah <= 0.0) {
            return 'Ki < ' . $fmt($this->batas_atas);
        }

        return $fmt($this->batas_bawah) . ' ≤ Ki < ' . $fmt($this->batas_atas);
    }

    public static function warnaOptions(): array
    {
        return [
            'rose' => 'Merah Darurat (Kloter 1)',
            'amber' => 'Kuning Siaga (Kloter 2)',
            'emerald' => 'Hijau Terkendali (Kloter 3)',
            'sky' => 'Biru Informatif',
            'indigo' => 'Nila / Khusus',
            'slate' => 'Abu-abu Netral',
        ];
    }
}
