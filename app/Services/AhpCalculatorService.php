<?php

namespace App\Services;

use App\Models\AhpComparison;
use App\Models\Kriteria;
use App\Models\PengaturanSpk;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AhpCalculatorService
{
    /**
     * Tabel Random Index (RI) Thomas L. Saaty untuk n = 1 s.d. 15
     * (Sesuai Sheet 1_Referensi_Parameter & materi DSS04).
     */
    public const RANDOM_INDEX = [
        1 => 0.00,
        2 => 0.00,
        3 => 0.58,
        4 => 0.90,
        5 => 1.12,
        6 => 1.24,
        7 => 1.32,
        8 => 1.41,
        9 => 1.45,
        10 => 1.49,
        11 => 1.51,
        12 => 1.48,
        13 => 1.56,
        14 => 1.57,
        15 => 1.59,
    ];

    /**
     * Daftar skala Saaty preset untuk dropdown matriks perbandingan.
     */
    public static function saatyPresets(): array
    {
        return [
            ['value' => 9.0, 'label' => '9 — Mutlak lebih penting'],
            ['value' => 8.0, 'label' => '8 — Antara sangat kuat & mutlak'],
            ['value' => 7.0, 'label' => '7 — Sangat jelas lebih penting'],
            ['value' => 6.0, 'label' => '6 — Antara lebih & sangat jelas'],
            ['value' => 5.0, 'label' => '5 — Lebih penting'],
            ['value' => 4.0, 'label' => '4 — Antara sedikit & lebih penting'],
            ['value' => 3.0, 'label' => '3 — Sedikit lebih penting'],
            ['value' => 2.0, 'label' => '2 — Mendekati sedikit lebih penting'],
            ['value' => 1.5, 'label' => '1,5 — Nilai antara (1 – 2)'],
            ['value' => 1.0, 'label' => '1 — Sama penting'],
            ['value' => 0.666667, 'label' => '1/1,5 (0,67) — Kebalikan 1,5'],
            ['value' => 0.5, 'label' => '1/2 (0,50) — Kebalikan 2'],
            ['value' => 0.333333, 'label' => '1/3 (0,33) — Kebalikan 3'],
            ['value' => 0.25, 'label' => '1/4 (0,25) — Kebalikan 4'],
            ['value' => 0.2, 'label' => '1/5 (0,20) — Kebalikan 5'],
            ['value' => 0.166667, 'label' => '1/6 (0,17) — Kebalikan 6'],
            ['value' => 0.142857, 'label' => '1/7 (0,14) — Kebalikan 7'],
            ['value' => 0.125, 'label' => '1/8 (0,13) — Kebalikan 8'],
            ['value' => 0.111111, 'label' => '1/9 (0,11) — Kebalikan 9'],
        ];
    }

    /**
     * Pastikan setiap pasangan kriteria aktif memiliki entri matriks AHP.
     */
    public function syncMatrixPairs(?Collection $kriterias = null): void
    {
        $kriterias ??= Kriteria::aktif()->get();
        $ids = $kriterias->pluck('id')->all();

        if (empty($ids)) {
            return;
        }

        $existing = AhpComparison::whereIn('kriteria_row_id', $ids)
            ->whereIn('kriteria_col_id', $ids)
            ->get()
            ->keyBy(fn (AhpComparison $row) => $row->kriteria_row_id . ':' . $row->kriteria_col_id);

        $now = now();
        $toInsert = [];

        foreach ($ids as $rowId) {
            foreach ($ids as $colId) {
                $key = $rowId . ':' . $colId;
                if (! isset($existing[$key])) {
                    $toInsert[] = [
                        'kriteria_row_id' => $rowId,
                        'kriteria_col_id' => $colId,
                        'nilai' => 1.0,
                        'catatan' => $rowId === $colId ? 'Diagonal utama' : 'Default perbandingan setara',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        if (! empty($toInsert)) {
            AhpComparison::insert($toInsert);
        }
    }

    /**
     * Simpan pasangan matriks segitiga atas dan otomatis isi kebalikannya (1/a),
     * lalu hitung ulang bobot EVN semua kriteria.
     *
     * @param  array<string, float>  $upperPairs  Format ['rowId_colId' => floatValue]
     */
    public function updateMatrix(array $upperPairs): array
    {
        $kriterias = Kriteria::aktif()->get();
        $this->syncMatrixPairs($kriterias);

        $validIds = $kriterias->pluck('id')->all();

        DB::transaction(function () use ($upperPairs, $validIds) {
            foreach ($validIds as $id) {
                AhpComparison::updateOrCreate(
                    ['kriteria_row_id' => $id, 'kriteria_col_id' => $id],
                    ['nilai' => 1.0]
                );
            }

            foreach ($upperPairs as $pairKey => $rawValue) {
                if (! str_contains((string) $pairKey, '_')) {
                    continue;
                }

                [$rowId, $colId] = array_map('intval', explode('_', (string) $pairKey, 2));

                if ($rowId === $colId || ! in_array($rowId, $validIds, true) || ! in_array($colId, $validIds, true)) {
                    continue;
                }

                $val = max(0.111111, min(9.0, (float) $rawValue));
                $reciprocal = 1.0 / $val;

                AhpComparison::updateOrCreate(
                    ['kriteria_row_id' => $rowId, 'kriteria_col_id' => $colId],
                    ['nilai' => round($val, 6)]
                );

                AhpComparison::updateOrCreate(
                    ['kriteria_row_id' => $colId, 'kriteria_col_id' => $rowId],
                    ['nilai' => round($reciprocal, 6)]
                );
            }
        });

        return $this->calculate(true);
    }

    /**
     * Hitung seluruh matriks AHP (Normalisasi, EVN, Lambda Max, CI, RI, CR)
     * menggunakan rumus persis materi DSS04 & Excel manual.
     */
    public function calculate(bool $persistWeights = false): array
    {
        $kriterias = Kriteria::aktif()->get();
        $n = $kriterias->count();
        $crLimit = (float) PengaturanSpk::getValue('batas_cr_maksimal', 0.10);

        if ($n === 0) {
            return [
                'n' => 0,
                'kriterias' => $kriterias,
                'matrix' => [],
                'column_sums' => [],
                'normalized' => [],
                'row_sums' => [],
                'evn' => [],
                'lambda_components' => [],
                'lambda_max' => 0.0,
                'ci' => 0.0,
                'ri' => 0.0,
                'cr' => 0.0,
                'cr_limit' => $crLimit,
                'is_consistent' => false,
                'can_evaluate_cr' => false,
                'status_label' => 'Belum ada kriteria aktif',
            ];
        }

        $this->syncMatrixPairs($kriterias);

        $ids = $kriterias->pluck('id')->all();
        $comparisons = AhpComparison::whereIn('kriteria_row_id', $ids)
            ->whereIn('kriteria_col_id', $ids)
            ->get()
            ->keyBy(fn (AhpComparison $row) => $row->kriteria_row_id . ':' . $row->kriteria_col_id);

        $matrix = [];
        $columnSums = array_fill_keys($ids, 0.0);

        foreach ($ids as $rId) {
            foreach ($ids as $cId) {
                $val = $rId === $cId
                    ? 1.0
                    : (float) ($comparisons[$rId . ':' . $cId]->nilai ?? 1.0);
                $matrix[$rId][$cId] = $val;
                $columnSums[$cId] += $val;
            }
        }

        $normalized = [];
        $rowSums = [];
        $evn = [];

        foreach ($ids as $rId) {
            $sum = 0.0;
            foreach ($ids as $cId) {
                $norm = $columnSums[$cId] > 0 ? $matrix[$rId][$cId] / $columnSums[$cId] : 0.0;
                $normalized[$rId][$cId] = $norm;
                $sum += $norm;
            }
            $rowSums[$rId] = $sum;
            $evn[$rId] = $sum / $n;
        }

        $lambdaComponents = [];
        $lambdaMax = 0.0;
        foreach ($ids as $id) {
            $comp = $columnSums[$id] * $evn[$id];
            $lambdaComponents[$id] = $comp;
            $lambdaMax += $comp;
        }

        $ri = self::RANDOM_INDEX[$n] ?? end(self::RANDOM_INDEX);
        $ci = $n > 1 ? ($lambdaMax - $n) / ($n - 1) : 0.0;
        // Clamp tiny negative floating-point rounding artifacts around zero
        if (abs($ci) < 1e-10) {
            $ci = 0.0;
        }

        $canEvaluateCr = $n >= 3 && $ri > 0;
        $cr = $canEvaluateCr ? ($ci / $ri) : 0.0;
        $isConsistent = $n === 1 || $n === 2 || ($cr <= $crLimit + 1e-9);

        if ($persistWeights) {
            DB::transaction(function () use ($ids, $evn) {
                Kriteria::whereNotIn('id', $ids)->update(['bobot_evn' => 0]);
                foreach ($ids as $id) {
                    Kriteria::where('id', $id)->update([
                        'bobot_evn' => round($evn[$id], 6),
                    ]);
                }
            });

            $kriterias = Kriteria::aktif()->get();
        }

        $statusLabel = match (true) {
            $n < 2 => 'Minimal 2 kriteria aktif diperlukan',
            $n === 2 => 'Otomatis Konsisten (n = 2)',
            $isConsistent => 'KONSISTEN (CR ≤ ' . number_format($crLimit * 100, 0) . '%)',
            default => 'TIDAK KONSISTEN (CR > ' . number_format($crLimit * 100, 0) . '%)',
        };

        // Hitung saran pasangan paling menyimpang jika CR tidak konsisten (sangat membantu untuk n > 4)
        $inconsistencyHints = [];
        if ($canEvaluateCr && ! $isConsistent) {
            $kById = $kriterias->keyBy('id');
            for ($i = 0; $i < $n; $i++) {
                for ($j = $i + 1; $j < $n; $j++) {
                    $rId = $ids[$i];
                    $cId = $ids[$j];
                    $actual = $matrix[$rId][$cId];
                    $ideal = $evn[$cId] > 0 ? ($evn[$rId] / $evn[$cId]) : 1.0;
                    $distortion = ($actual > 0 && $ideal > 0)
                        ? max($actual / $ideal, $ideal / $actual)
                        : 1.0;
                    $inconsistencyHints[] = [
                        'row_kode' => $kById[$rId]->kode,
                        'col_kode' => $kById[$cId]->kode,
                        'actual' => $actual,
                        'suggested' => max(0.1111, min(9.0, $ideal)),
                        'distortion' => $distortion,
                    ];
                }
            }
            usort($inconsistencyHints, fn ($a, $b) => $b['distortion'] <=> $a['distortion']);
            $inconsistencyHints = array_slice($inconsistencyHints, 0, 3);
        }

        return [
            'n' => $n,
            'kriterias' => $kriterias,
            'matrix' => $matrix,
            'column_sums' => $columnSums,
            'normalized' => $normalized,
            'row_sums' => $rowSums,
            'evn' => $evn,
            'lambda_components' => $lambdaComponents,
            'lambda_max' => $lambdaMax,
            'ci' => $ci,
            'ri' => $ri,
            'cr' => $cr,
            'cr_limit' => $crLimit,
            'is_consistent' => $isConsistent,
            'can_evaluate_cr' => $canEvaluateCr,
            'status_label' => $statusLabel,
            'inconsistency_hints' => $inconsistencyHints,
        ];
    }
}
