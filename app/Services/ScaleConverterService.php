<?php

namespace App\Services;

use App\Models\KloterPrioritas;
use App\Models\Kriteria;
use App\Models\PengaturanSpk;
use App\Models\SubKriteria;

class ScaleConverterService
{
    public function __construct(private readonly AhpCalculatorService $ahpService)
    {
    }

    /**
     * Konversi nilai mentah lapangan suatu kriteria ke entri SubKriteria (skala 1-5).
     */
    public function convert(Kriteria $kriteria, float $rawValue): ?SubKriteria
    {
        $subs = $kriteria->relationLoaded('subKriterias')
            ? $kriteria->subKriterias
            : $kriteria->subKriterias()->orderBy('nilai_skala')->get();

        foreach ($subs as $sub) {
            if ($sub->matchesValue($rawValue)) {
                return $sub;
            }
        }

        return null;
    }

    /**
     * Tentukan kloter prioritas untuk nilai utilitas ARAS Ki dalam persen (0 - 100).
     */
    public function classifyKloter(float $scorePercent): ?KloterPrioritas
    {
        $kloters = KloterPrioritas::aktif()->get();

        foreach ($kloters as $kloter) {
            if ($kloter->matchesScorePercent($scorePercent)) {
                return $kloter;
            }
        }

        return null;
    }

    /**
     * Audit kesiapan seluruh parameter sebelum memasuki Tahap 2 (Input Posko & Perhitungan ARAS).
     */
    public function auditReadiness(): array
    {
        $kriterias = Kriteria::aktif()->with('subKriterias')->get();
        $ahp = $this->ahpService->calculate(false);
        $kloters = KloterPrioritas::aktif()->get();

        $totalBobotEvn = $kriterias->sum('bobot_evn');
        $bobotValid = $kriterias->count() >= 2 && abs($totalBobotEvn - 1.0) <= 0.005;

        $kriteriaKurangSkala = [];
        foreach ($kriterias as $k) {
            $scales = $k->subKriterias->pluck('nilai_skala')->unique()->sort()->values()->all();
            if (count($scales) < 5) {
                $kriteriaKurangSkala[] = $k->kode . ' (' . count($scales) . '/5 skala)';
            }
        }

        $checks = [
            [
                'label' => 'Kriteria Penilaian Aktif',
                'ok' => $kriterias->count() >= 2 && $kriterias->count() <= 15,
                'detail' => $kriterias->count() . ' kriteria aktif (minimal 2, maksimal 15 sesuai tabel RI Saaty)',
                'route' => 'kriteria.index',
            ],
            [
                'label' => 'Konsistensi Matriks AHP',
                'ok' => $kriterias->count() >= 2 && $ahp['is_consistent'],
                'detail' => $kriterias->count() >= 3
                    ? 'CR = ' . number_format($ahp['cr'], 4, ',', '.') . ' (' . number_format($ahp['cr'] * 100, 2, ',', '.') . '%) — ' . $ahp['status_label']
                    : $ahp['status_label'],
                'route' => 'ahp.index',
            ],
            [
                'label' => 'Total Bobot EVN AHP',
                'ok' => $bobotValid,
                'detail' => 'Total = ' . number_format($totalBobotEvn * 100, 2, ',', '.') . '% (harus 100,00%)',
                'route' => 'ahp.index',
            ],
            [
                'label' => 'Kelengkapan Skala Konversi 1–5',
                'ok' => $kriterias->count() > 0 && empty($kriteriaKurangSkala),
                'detail' => empty($kriteriaKurangSkala)
                    ? 'Semua ' . $kriterias->count() . ' kriteria memiliki rentang skala 1–5 lengkap'
                    : 'Belum lengkap: ' . implode(', ', $kriteriaKurangSkala),
                'route' => 'sub-kriteria.index',
            ],
            [
                'label' => 'Klasifikasi Kloter Distribusi',
                'ok' => $kloters->count() >= 2,
                'detail' => $kloters->count() . ' kloter aktif terdefinisi beserta rekomendasi aksi BPBD',
                'route' => 'kloter.index',
            ],
        ];

        $passedCount = collect($checks)->where('ok', true)->count();
        $totalCount = count($checks);

        return [
            'checks' => $checks,
            'passed' => $passedCount,
            'total' => $totalCount,
            'percent' => $totalCount > 0 ? (int) round(($passedCount / $totalCount) * 100) : 0,
            'ready' => $passedCount === $totalCount,
        ];
    }
}
