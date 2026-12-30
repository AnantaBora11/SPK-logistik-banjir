<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanSpk extends Model
{
    protected $table = 'pengaturan_spks';

    protected $fillable = [
        'key',
        'label',
        'value',
        'type',
        'satuan',
        'grup',
        'deskripsi',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $item = static::where('key', $key)->first();
        if (! $item) {
            return $default;
        }

        return match ($item->type) {
            'number' => is_numeric($item->value) ? (float) $item->value : $default,
            'boolean' => filter_var($item->value, FILTER_VALIDATE_BOOLEAN),
            default => $item->value ?? $default,
        };
    }

    public static function setValue(string $key, mixed $value): void
    {
        static::where('key', $key)->update([
            'value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value,
        ]);
    }

    public static function allAsMap(): array
    {
        return static::query()
            ->get()
            ->mapWithKeys(function (self $item) {
                $val = match ($item->type) {
                    'number' => is_numeric($item->value) ? (float) $item->value : $item->value,
                    'boolean' => filter_var($item->value, FILTER_VALIDATE_BOOLEAN),
                    default => $item->value,
                };

                return [$item->key => $val];
            })
            ->all();
    }
}
