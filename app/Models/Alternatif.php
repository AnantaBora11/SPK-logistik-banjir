<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Alternatif extends Model
{
    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_DIKIRIM = 'dikirim';
    public const STATUS_TERSUPLAI = 'tersuplai';

    protected $table = 'alternatifs';

    protected $fillable = [
        'operasi_bencana_id',
        'dataset',
        'kode',
        'nama',
        'kecamatan',
        'kota_kabupaten',
        'jumlah_pengungsi',
        'jumlah_posko',
        'stok_beras_kg',
        'tma_maks_cm',
        'rw_terdampak',
        'total_rw',
        'jarak_km',
        'catatan',
        'is_active',
        'status_distribusi',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_pengungsi' => 'integer',
            'jumlah_posko' => 'integer',
            'stok_beras_kg' => 'float',
            'tma_maks_cm' => 'integer',
            'rw_terdampak' => 'integer',
            'total_rw' => 'integer',
            'jarak_km' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function operasi(): BelongsTo
    {
        return $this->belongsTo(OperasiBencana::class, 'operasi_bencana_id');
    }

    public function nilais(): HasMany
    {
        return $this->hasMany(AlternatifNilai::class, 'alternatif_id');
    }

    public function pengirimans(): HasMany
    {
        return $this->hasMany(PengirimanLogistik::class, 'alternatif_id')->latest('waktu_berangkat');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeUntukOperasi(Builder $query, ?int $operasiId): Builder
    {
        if (! $operasiId) {
            return $query;
        }

        return $query->where('operasi_bencana_id', $operasiId);
    }

    public function getNilaiUntukKriteria(int $kriteriaId): ?float
    {
        $item = $this->relationLoaded('nilais')
            ? $this->nilais->firstWhere('kriteria_id', $kriteriaId)
            : $this->nilais()->where('kriteria_id', $kriteriaId)->first();

        return $item ? (float) $item->nilai_mentah : null;
    }

    public static function statusDistribusiOptions(): array
    {
        return [
            self::STATUS_MENUNGGU => 'Menunggu',
            self::STATUS_DIKIRIM => 'Dalam Perjalanan',
            self::STATUS_TERSUPLAI => 'Tersuplai',
        ];
    }

    public function getStatusDistribusiLabelAttribute(): string
    {
        return match ($this->status_distribusi) {
            self::STATUS_DIKIRIM => 'Dalam Perjalanan',
            self::STATUS_TERSUPLAI => 'Tersuplai',
            default => 'Menunggu',
        };
    }

    /**
     * Estimasi kebutuhan beras (kg) untuk memenuhi standar buffer stock 3 hari BNPB (Perka BNPB No. 23/2014).
     */
    public function rekomendasiBerasKg(float $konsumsiPerJiwa = 0.4, int $targetHari = 3): float
    {
        if ($this->jumlah_pengungsi <= 0) {
            return 100.0;
        }

        $targetTotal = $this->jumlah_pengungsi * $konsumsiPerJiwa * $targetHari;
        $stokSaatIni = (float) ($this->stok_beras_kg ?? ($this->jumlah_posko * 75));
        $kekurangan = max(50.0, $targetTotal - $stokSaatIni);

        // Bulatkan ke kelipatan 25 kg (1 karung beras BPBD = 25 kg)
        return ceil($kekurangan / 25) * 25;
    }
}
