<?php

namespace App\Services;

use App\Models\Alternatif;
use App\Models\KloterPrioritas;
use App\Models\Kriteria;
use App\Models\OperasiBencana;
use App\Models\PengirimanLogistik;

class ArasCalculatorService
{
    public function __construct(
        private readonly AhpCalculatorService $ahpService,
        private readonly ScaleConverterService $converterService,
    ) {
    }

    /**
     * Jalankan perhitungan ARAS lengkap (Tahap 0 s.d. Tahap 5) untuk suatu Operasi Bencana
     * menggunakan Bobot EVN Eksak hasil Matriks AHP.
     */
    public function calculate(?OperasiBencana $operasi = null): array
    {
        $operasi ??= OperasiBencana::resolveActive();
        $kriterias = Kriteria::aktif()->with('subKriterias')->get();
        $kloters = KloterPrioritas::aktif()->get();
        $ahp = $this->ahpService->calculate(false);

        $allAlternatifs = $operasi
            ? Alternatif::aktif()
                ->untukOperasi($operasi->id)
                ->with(['nilais', 'pengirimans'])
                ->orderByRaw('LENGTH(kode), kode')
                ->get()
            : collect();

        $weights = [];
        foreach ($kriterias as $k) {
            $weights[$k->id] = (float) $k->bobot_evn;
        }
        $totalWeight = array_sum($weights);

        // Tahap 0: Konversi nilai lapangan -> skala 1-5 & audit kelengkapan
        $rawValues = [];
        $scaleMatrix = [];
        $scaleMeta = [];
        $validAlternatifs = collect();
        $incompleteAlternatifs = [];
        $missingByKriteria = [];

        foreach ($allAlternatifs as $alt) {
            $missing = [];
            $outOfRange = [];
            $altRaw = [];
            $altScales = [];
            $altMeta = [];

            foreach ($kriterias as $k) {
                $raw = $alt->getNilaiUntukKriteria($k->id);
                if ($raw === null) {
                    $missing[] = $k->kode;
                    $missingByKriteria[$k->id]['kriteria'] = $k;
                    $missingByKriteria[$k->id]['count'] = ($missingByKriteria[$k->id]['count'] ?? 0) + 1;
                    continue;
                }

                $sub = $this->converterService->convert($k, $raw);
                if (! $sub) {
                    $outOfRange[] = "{$k->kode} ({$raw})";
                    continue;
                }

                $altRaw[$k->id] = $raw;
                $altScales[$k->id] = (int) $sub->nilai_skala;
                $altMeta[$k->id] = [
                    'skala' => (int) $sub->nilai_skala,
                    'label' => $sub->label,
                    'warna' => $sub->warna,
                ];
            }

            if (empty($missing) && empty($outOfRange) && $kriterias->isNotEmpty()) {
                $validAlternatifs->push($alt);
                $rawValues[$alt->id] = $altRaw;
                $scaleMatrix[$alt->id] = $altScales;
                $scaleMeta[$alt->id] = $altMeta;
            } else {
                $incompleteAlternatifs[] = [
                    'alternatif' => $alt,
                    'missing' => $missing,
                    'out_of_range' => $outOfRange,
                ];
            }
        }

        if (! $operasi || $kriterias->count() < 2 || $validAlternatifs->isEmpty() || $totalWeight <= 0) {
            return [
                'ready' => false,
                'operasi' => $operasi,
                'kriterias' => $kriterias,
                'kloters' => $kloters,
                'ahp' => $ahp,
                'weights' => $weights,
                'total_weight' => $totalWeight,
                'primary_kriteria' => null,
                'alternatifs' => $validAlternatifs,
                'all_count' => $allAlternatifs->count(),
                'incomplete_alternatifs' => $incompleteAlternatifs,
                'missing_by_kriteria' => array_values($missingByKriteria),
                'a0' => [],
                'raw_values' => $rawValues,
                'scale_matrix' => $scaleMatrix,
                'scale_meta' => $scaleMeta,
                'col_sum_x' => [],
                'inverse_cost' => [],
                'col_sum_inv' => [],
                'normalized' => [],
                'col_sum_norm' => [],
                'weighted' => [],
                's_values' => [],
                'k_values' => [],
                'rankings' => [],
                'kloter_summary' => [],
                'avg_ki_percent' => 0.0,
                'total_pengungsi' => 0,
            ];
        }

        // Tahap 1: Bentuk baris ideal A0 & jumlah kolom X_ij (termasuk A0)
        $a0 = [];
        $colSumX = [];

        foreach ($kriterias as $k) {
            $colVals = $validAlternatifs->map(fn (Alternatif $a) => $scaleMatrix[$a->id][$k->id])->all();
            $a0[$k->id] = $k->sifat === 'benefit' ? max($colVals) : min($colVals);
            $colSumX[$k->id] = $a0[$k->id] + array_sum($colVals);
        }

        $rowKeys = array_merge(['A0'], $validAlternatifs->pluck('id')->all());

        // Tahap 2: Normalisasi (Benefit 1-tahap, Cost 2-tahap invers 1/X)
        $inverseCost = [];
        $colSumInv = [];
        $normalized = [];
        $colSumNorm = [];

        foreach ($kriterias as $k) {
            if ($k->sifat === 'cost') {
                $sumInv = 0.0;
                foreach ($rowKeys as $rk) {
                    $xVal = $rk === 'A0' ? $a0[$k->id] : $scaleMatrix[$rk][$k->id];
                    $inv = $xVal > 0 ? (1.0 / $xVal) : 0.0;
                    $inverseCost[$rk][$k->id] = $inv;
                    $sumInv += $inv;
                }
                $colSumInv[$k->id] = $sumInv;

                $sumNorm = 0.0;
                foreach ($rowKeys as $rk) {
                    $norm = $sumInv > 0 ? ($inverseCost[$rk][$k->id] / $sumInv) : 0.0;
                    $normalized[$rk][$k->id] = $norm;
                    $sumNorm += $norm;
                }
                $colSumNorm[$k->id] = $sumNorm;
            } else {
                $sumNorm = 0.0;
                foreach ($rowKeys as $rk) {
                    $xVal = $rk === 'A0' ? $a0[$k->id] : $scaleMatrix[$rk][$k->id];
                    $norm = $colSumX[$k->id] > 0 ? ($xVal / $colSumX[$k->id]) : 0.0;
                    $normalized[$rk][$k->id] = $norm;
                    $sumNorm += $norm;
                }
                $colSumNorm[$k->id] = $sumNorm;
            }
        }

        // Tahap 3 & 4: Matriks Terbobot D_ij & Fungsi Optimum S_i
        $weighted = [];
        $sValues = [];

        foreach ($rowKeys as $rk) {
            $s = 0.0;
            foreach ($kriterias as $k) {
                $d = $normalized[$rk][$k->id] * $weights[$k->id];
                $weighted[$rk][$k->id] = $d;
                $s += $d;
            }
            $sValues[$rk] = $s;
        }

        // Tahap 5: Nilai Utilitas K_i = S_i / S_0
        $s0 = $sValues['A0'] ?? 0.0;
        $kValues = ['A0' => 1.0];

        $primaryKriteria = $kriterias->sortByDesc(fn (Kriteria $k) => $weights[$k->id])->first();

        $rankingRows = [];
        foreach ($validAlternatifs as $alt) {
            $ki = $s0 > 0 ? ($sValues[$alt->id] / $s0) : 0.0;
            $kValues[$alt->id] = $ki;
            $scorePercent = $ki * 100.0;
            $kloter = $this->converterService->classifyKloter($scorePercent);
            $primaryRaw = $primaryKriteria ? ($rawValues[$alt->id][$primaryKriteria->id] ?? 0.0) : 0.0;

            $activeShipment = $alt->pengirimans->firstWhere('status', PengirimanLogistik::STATUS_PERJALANAN);
            $deliveredKg = $alt->pengirimans
                ->where('status', PengirimanLogistik::STATUS_DITERIMA)
                ->sum('volume_beras_kg');

            $rankingRows[] = [
                'alternatif' => $alt,
                'raw' => $rawValues[$alt->id],
                'scales' => $scaleMatrix[$alt->id],
                'scale_meta' => $scaleMeta[$alt->id],
                's_i' => $sValues[$alt->id],
                'k_i' => $ki,
                'score_percent' => $scorePercent,
                'kloter' => $kloter,
                'rekomendasi' => $kloter?->rekomendasi_aksi ?? 'Belum masuk klasifikasi kloter',
                'primary_raw' => $primaryRaw,
                'primary_sifat' => $primaryKriteria?->sifat ?? 'benefit',
                'primary_kode' => $primaryKriteria?->kode ?? 'C1',
                'active_shipment' => $activeShipment,
                'delivered_kg' => (float) $deliveredKg,
            ];
        }

        usort($rankingRows, static function (array $a, array $b): int {
            $kDiff = round($b['k_i'], 8) <=> round($a['k_i'], 8);
            if ($kDiff !== 0) {
                return $kDiff;
            }

            $pDiff = $a['primary_sifat'] === 'benefit'
                ? ($b['primary_raw'] <=> $a['primary_raw'])
                : ($a['primary_raw'] <=> $b['primary_raw']);
            if ($pDiff !== 0) {
                return $pDiff;
            }

            $pengDiff = $b['alternatif']->jumlah_pengungsi <=> $a['alternatif']->jumlah_pengungsi;
            if ($pengDiff !== 0) {
                return $pengDiff;
            }

            return strnatcmp($a['alternatif']->kode, $b['alternatif']->kode);
        });

        $scoreCounts = [];
        foreach ($rankingRows as $row) {
            $key = number_format($row['k_i'], 6, '.', '');
            $scoreCounts[$key] = ($scoreCounts[$key] ?? 0) + 1;
        }

        foreach ($rankingRows as $idx => &$row) {
            $row['rank'] = $idx + 1;
            $key = number_format($row['k_i'], 6, '.', '');
            $row['is_tied'] = ($scoreCounts[$key] ?? 0) > 1;
        }
        unset($row);

        $kloterSummary = [];
        foreach ($kloters as $kl) {
            $matchedRows = array_filter($rankingRows, fn ($r) => $r['kloter']?->id === $kl->id);
            $kloterSummary[] = [
                'kloter' => $kl,
                'count' => count($matchedRows),
                'pengungsi' => array_sum(array_map(fn ($r) => $r['alternatif']->jumlah_pengungsi, $matchedRows)),
                'percent_lokasi' => count($rankingRows) > 0 ? (count($matchedRows) / count($rankingRows)) * 100 : 0,
            ];
        }

        $avgKiPercent = count($rankingRows) > 0
            ? array_sum(array_column($rankingRows, 'score_percent')) / count($rankingRows)
            : 0.0;
        $totalPengungsi = array_sum(array_map(fn ($r) => $r['alternatif']->jumlah_pengungsi, $rankingRows));

        return [
            'ready' => true,
            'operasi' => $operasi,
            'kriterias' => $kriterias,
            'kloters' => $kloters,
            'ahp' => $ahp,
            'weights' => $weights,
            'total_weight' => $totalWeight,
            'primary_kriteria' => $primaryKriteria,
            'alternatifs' => $validAlternatifs,
            'all_count' => $allAlternatifs->count(),
            'incomplete_alternatifs' => $incompleteAlternatifs,
            'missing_by_kriteria' => array_values($missingByKriteria),
            'a0' => $a0,
            'raw_values' => $rawValues,
            'scale_matrix' => $scaleMatrix,
            'scale_meta' => $scaleMeta,
            'col_sum_x' => $colSumX,
            'inverse_cost' => $inverseCost,
            'col_sum_inv' => $colSumInv,
            'normalized' => $normalized,
            'col_sum_norm' => $colSumNorm,
            'weighted' => $weighted,
            's_values' => $sValues,
            'k_values' => $kValues,
            'rankings' => $rankingRows,
            'kloter_summary' => $kloterSummary,
            'avg_ki_percent' => $avgKiPercent,
            'total_pengungsi' => $totalPengungsi,
        ];
    }
}
