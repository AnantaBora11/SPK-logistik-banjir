<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengirimanLogistik extends Model
{
    public const STATUS_PERJALANAN = 'dalam_perjalanan';
    public const STATUS_DITERIMA = 'diterima';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    protected $table = 'pengiriman_logistiks';

    protected $fillable = [
        'nomor_spp',
        'operasi_bencana_id',
        'alternatif_id',
        'kloter_kode',
        'skor_aras_saat_kirim',
        'armada',
        'penanggung_jawab',
        'volume_beras_kg',
        'paket_rentan',
        'paket_sembako',
        'status',
        'waktu_berangkat',
        'waktu_diterima',
        'penerima_posko',
        'c3_sebelum',
        'c3_sesudah',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'skor_aras_saat_kirim' => 'float',
            'volume_beras_kg' => 'float',
            'paket_rentan' => 'integer',
            'paket_sembako' => 'integer',
            'waktu_berangkat' => 'datetime',
            'waktu_diterima' => 'datetime',
            'c3_sebelum' => 'float',
            'c3_sesudah' => 'float',
        ];
    }

    public function operasi(): BelongsTo
    {
        return $this->belongsTo(OperasiBencana::class, 'operasi_bencana_id');
    }

    public function alternatif(): BelongsTo
    {
        return $this->belongsTo(Alternatif::class, 'alternatif_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PERJALANAN => 'Dalam Perjalanan',
            self::STATUS_DITERIMA => 'Diterima Posko',
            self::STATUS_DIBATALKAN => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }

    public static function generateNomorSpp(): string
    {
        $prefix = 'SPP-' . now()->format('Ym') . '-';
        $count = static::where('nomor_spp', 'like', $prefix . '%')->count() + 1;

        while (static::where('nomor_spp', $prefix . str_pad((string) $count, 4, '0', STR_PAD_LEFT))->exists()) {
            $count++;
        }

        return $prefix . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
