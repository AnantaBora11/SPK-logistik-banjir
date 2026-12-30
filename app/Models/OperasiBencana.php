<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OperasiBencana extends Model
{
    public const STATUS_AKTIF = 'aktif';
    public const STATUS_SIAGA = 'siaga';
    public const STATUS_SELESAI = 'selesai';

    protected $table = 'operasi_bencanas';

    protected $fillable = [
        'kode',
        'nama',
        'jenis_bencana',
        'wilayah',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function alternatifs(): HasMany
    {
        return $this->hasMany(Alternatif::class, 'operasi_bencana_id');
    }

    public function pengirimans(): HasMany
    {
        return $this->hasMany(PengirimanLogistik::class, 'operasi_bencana_id');
    }

    public function scopeTerbaru(Builder $query): Builder
    {
        return $query->orderByRaw("CASE status WHEN 'aktif' THEN 1 WHEN 'siaga' THEN 2 ELSE 3 END")
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id');
    }

    /**
     * Ambil operasi aktif yang dipilih user (via query/session), fallback ke operasi aktif terbaru.
     */
    public static function resolveActive(?int $requestedId = null): ?self
    {
        if ($requestedId) {
            $found = static::find($requestedId);
            if ($found) {
                session(['active_operasi_id' => $found->id]);

                return $found;
            }
        }

        $sessionId = session('active_operasi_id');
        if ($sessionId) {
            $found = static::find($sessionId);
            if ($found) {
                return $found;
            }
        }

        return static::terbaru()->first();
    }

    public static function statusOptions(): array
    {
        return [
            self::STATUS_AKTIF => 'Tanggap Darurat (Aktif)',
            self::STATUS_SIAGA => 'Siaga Darurat',
            self::STATUS_SELESAI => 'Selesai / Arsip',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusOptions()[$this->status] ?? ucfirst($this->status);
    }
}
