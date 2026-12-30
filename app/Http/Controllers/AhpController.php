<?php

namespace App\Http\Controllers;

use App\Services\AhpCalculatorService;
use App\Services\SpkDefaultResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AhpController extends Controller
{
    public function __construct(
        private readonly AhpCalculatorService $ahpService,
        private readonly SpkDefaultResetService $resetService,
    ) {
    }

    public function index(): View
    {
        $ahp = $this->ahpService->calculate(true);
        $presets = AhpCalculatorService::saatyPresets();
        $riTable = AhpCalculatorService::RANDOM_INDEX;

        return view('ahp.index', compact(
            'ahp',
            'presets',
            'riTable',
        ));
    }

    public function updateMatrix(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pairs' => ['required', 'array'],
            'pairs.*' => ['required', 'numeric', 'min:0.111111', 'max:9'],
        ], [
            'pairs.*.min' => 'Nilai perbandingan minimal adalah 1/9 (0,1111).',
            'pairs.*.max' => 'Nilai perbandingan maksimal adalah 9 sesuai skala Saaty.',
        ]);

        $result = $this->ahpService->updateMatrix($validated['pairs']);

        $crPercent = number_format($result['cr'] * 100, 2, ',', '.');
        $limitPercent = number_format($result['cr_limit'] * 100, 0, ',', '.');

        if (! $result['is_consistent']) {
            return redirect()
                ->route('ahp.index')
                ->with('warning', "Matriks AHP disimpan, namun hasil uji konsistensi TIDAK KONSISTEN (CR = {$crPercent}% > {$limitPercent}%). Mohon sesuaikan kembali nilai perbandingan agar konsisten.");
        }

        return redirect()
            ->route('ahp.index')
            ->with('success', "Matriks AHP berhasil diperbarui & bobot EVN disimpan! Hasil uji konsistensi: CR = {$crPercent}% (≤ {$limitPercent}% — KONSISTEN).");
    }

    public function reset(): RedirectResponse
    {
        $this->resetService->resetAhpOnly();

        return redirect()
            ->route('ahp.index')
            ->with('success', 'Matriks perbandingan AHP berhasil dikembalikan ke nilai default proyek BPBD (CR = 0,0090 — KONSISTEN).');
    }
}
