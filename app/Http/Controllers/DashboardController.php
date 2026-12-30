<?php

namespace App\Http\Controllers;

use App\Models\Alternatif;
use App\Models\KloterPrioritas;
use App\Models\Kriteria;
use App\Models\OperasiBencana;
use App\Models\PengaturanSpk;
use App\Models\PengirimanLogistik;
use App\Models\SubKriteria;
use App\Services\AhpCalculatorService;
use App\Services\ArasCalculatorService;
use App\Services\ScaleConverterService;
use App\Services\SpkDefaultResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly AhpCalculatorService $ahpService,
        private readonly ScaleConverterService $converterService,
        private readonly SpkDefaultResetService $resetService,
        private readonly ArasCalculatorService $arasService,
    ) {
    }

    public function index(Request $request): View
    {
        $operasis = OperasiBencana::terbaru()->withCount('alternatifs')->get();
        $operasi = OperasiBencana::resolveActive($request->integer('operasi_id') ?: null);

        $kriterias = Kriteria::terurut()->with('subKriterias')->get();
        $kriteriasAktif = $kriterias->where('is_active', true)->values();
        $ahp = $this->ahpService->calculate(false);
        $kloters = KloterPrioritas::terurut()->get();
        $settings = PengaturanSpk::allAsMap();
        $readiness = $this->converterService->auditReadiness();

        $totalSubKriteria = SubKriteria::count();
        $totalBobotEvn = $kriteriasAktif->sum('bobot_evn');

        $arasSnapshot = $this->arasService->calculate($operasi);
        $totalLokasiOperasi = $operasi ? Alternatif::where('operasi_bencana_id', $operasi->id)->count() : 0;

        // Telemetri distribusi armada & logistik pada operasi aktif
        $shipments = $operasi
            ? PengirimanLogistik::where('operasi_bencana_id', $operasi->id)->with('alternatif')->latest('waktu_berangkat')->get()
            : collect();

        $dispatchStats = [
            'menunggu' => $operasi ? Alternatif::aktif()->where('operasi_bencana_id', $operasi->id)->where('status_distribusi', Alternatif::STATUS_MENUNGGU)->count() : 0,
            'dalam_perjalanan' => $shipments->where('status', PengirimanLogistik::STATUS_PERJALANAN)->count(),
            'diterima' => $shipments->where('status', PengirimanLogistik::STATUS_DITERIMA)->count(),
            'total_beras_kg' => (float) $shipments->where('status', PengirimanLogistik::STATUS_DITERIMA)->sum('volume_beras_kg'),
            'recent' => $shipments->take(4),
        ];

        return view('dashboard.index', compact(
            'operasis',
            'operasi',
            'kriterias',
            'kriteriasAktif',
            'ahp',
            'kloters',
            'settings',
            'readiness',
            'totalSubKriteria',
            'totalBobotEvn',
            'arasSnapshot',
            'totalLokasiOperasi',
            'dispatchStats',
        ));
    }

    public function tahapBerikutnya(): RedirectResponse
    {
        return redirect()->route('aras.index');
    }

    public function resetAll(): RedirectResponse
    {
        $this->resetService->resetAll();
        $operasi = $this->resetService->resetOperasiDefault();
        session(['active_operasi_id' => $operasi->id]);

        return redirect()
            ->route('dashboard')
            ->with('success', 'Standar SOP (Kriteria, AHP, Skala 1–5, Kloter) serta operasi tanggap darurat utama berhasil dipulihkan ke konfigurasi awal BPBD.');
    }
}
