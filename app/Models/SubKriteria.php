<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubKriteria extends Model
{
    protected $table = 'sub_kriterias';

    protected $fillable = [
        'kriteria_id',
        'nilai_skala',
        'label',
        'operator',
        'batas_bawah',
        'batas_atas',
        'keterangan',
        'warna',
    ];

    protected function casts(): array
    {
        return [
            'nilai_skala' => 'integer',
            'batas_bawah' => 'float',
            'batas_atas' => 'float',
        ];
    }

    public function kriteria(): BelongsTo
    {
        return $this->belongsTo(Kriteria::class, 'kriteria_id');
    }

    /**
     * Uji apakah nilai numerik lapangan masuk ke rentang sub-kriteria ini.
     */
    public function matchesValue(float $value): bool
    {
        return match ($this->operator) {
            'lt' => $this->batas_atas !== null && $value < $this->batas_atas,
            'lte' => $this->batas_atas !== null && $value <= $this->batas_atas,
            'between' => $this->batas_bawah !== null && $this->batas_atas !== null
                && $value >= $this->batas_bawah && $value <= $this->batas_atas,
            'gt_lte' => $this->batas_bawah !== null && $this->batas_atas !== null
                && $value > $this->batas_bawah && $value <= $this->batas_atas,
            'gte' => $this->batas_bawah !== null && $value >= $this->batas_bawah,
            'gt' => $this->batas_bawah !== null && $value > $this->batas_bawah,
            default => false,
        };
    }

    /**
     * Format rentang human-readable untuk tampilan tabel & kartu.
     */
    public function getRentangFormatAttribute(): string
    {
        $satuan = $this->kriteria?->satuan ? ' ' . $this->kriteria->satuan : '';
        $fmt = static function (?float $num): string {
            if ($num === null) {
                return '-';
            }

            return rtrim(rtrim(number_format($num, 2, ',', '.'), '0'), ',');
        };

        return match ($this->operator) {
            'lt' => '< ' . $fmt($this->batas_atas) . $satuan,
            'lte' => '≤ ' . $fmt($this->batas_atas) . $satuan,
            'between' => $fmt($this->batas_bawah) . ' – ' . $fmt($this->batas_atas) . $satuan,
            'gt_lte' => '> ' . $fmt($this->batas_bawah) . ' s.d. ' . $fmt($this->batas_atas) . $satuan,
            'gte' => '≥ ' . $fmt($this->batas_bawah) . $satuan,
            'gt' => '> ' . $fmt($this->batas_bawah) . $satuan,
            default => $this->keterangan ?? '-',
        };
    }

    public static function operatorOptions(): array
    {
        return [
            'lt' => 'Kurang dari (< Batas Atas)',
            'lte' => 'Kurang dari atau sama dengan (≤ Batas Atas)',
            'between' => 'Di antara inklusif (Batas Bawah ≤ x ≤ Batas Atas)',
            'gt_lte' => 'Lebih dari Bawah s.d. Atas (Bawah < x ≤ Atas — cocok untuk desimal)',
            'gte' => 'Lebih dari atau sama dengan (≥ Batas Bawah)',
            'gt' => 'Lebih dari (> Batas Bawah)',
        ];
    }
}
