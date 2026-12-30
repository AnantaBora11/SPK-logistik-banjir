<?php

namespace App\Http\Controllers;

use App\Models\KloterPrioritas;
use App\Models\PengaturanSpk;
use App\Services\ScaleConverterService;
use App\Services\SpkDefaultResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KloterController extends Controller
{
    public function __construct(
        private readonly ScaleConverterService $converterService,
        private readonly SpkDefaultResetService $resetService,
    ) {
    }

    public function index(Request $request): View
    {
        $kloters = KloterPrioritas::terurut()->get();
        $pengaturanByGrup = PengaturanSpk::query()->orderBy('id')->get()->groupBy('grup');

        $simScore = $request->filled('sim_ki') ? (float) $request->input('sim_ki') : null;
        $simKloter = $simScore !== null ? $this->converterService->classifyKloter($simScore) : null;

        return view('kloter.index', compact(
            'kloters',
            'pengaturanByGrup',
            'simScore',
            'simKloter',
        ));
    }

    public function create(): View
    {
        $nextUrutan = ((int) KloterPrioritas::max('urutan')) + 1;

        return view('kloter.form', [
            'kloter' => new KloterPrioritas([
                'urutan' => $nextUrutan,
                'kode' => 'KLOTER-' . $nextUrutan,
                'warna' => 'sky',
                'is_active' => true,
            ]),
            'warnaOptions' => KloterPrioritas::warnaOptions(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateKloter($request);
        $kloter = KloterPrioritas::create($validated);

        return redirect()
            ->route('kloter.index')
            ->with('success', "Klasifikasi {$kloter->nama} berhasil ditambahkan.");
    }

    public function edit(KloterPrioritas $kloter): View
    {
        return view('kloter.form', [
            'kloter' => $kloter,
            'warnaOptions' => KloterPrioritas::warnaOptions(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, KloterPrioritas $kloter): RedirectResponse
    {
        $validated = $this->validateKloter($request, $kloter);
        $kloter->update($validated);

        return redirect()
            ->route('kloter.index')
            ->with('success', "Klasifikasi {$kloter->nama} berhasil diperbarui.");
    }

    public function destroy(KloterPrioritas $kloter): RedirectResponse
    {
        $nama = $kloter->nama;
        $kloter->delete();

        return redirect()
            ->route('kloter.index')
            ->with('success', "Klasifikasi {$nama} berhasil dihapus.");
    }

    public function resetKloter(): RedirectResponse
    {
        $this->resetService->resetKloter();

        return redirect()
            ->route('kloter.index')
            ->with('success', 'Klasifikasi Kloter Distribusi (Kloter 1 ≥ 70%, Kloter 2 35–69,9%, Kloter 3 < 35%) berhasil dikembalikan ke default.');
    }

    public function updatePengaturan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.nama_instansi' => ['required', 'string', 'max:150'],
            'settings.nama_gudang_utama' => ['required', 'string', 'max:255'],
            'settings.gudang_lat' => ['required', 'numeric', 'between:-90,90'],
            'settings.gudang_lng' => ['required', 'numeric', 'between:-180,180'],
            'settings.batas_cr_maksimal' => ['required', 'numeric', 'min:0.01', 'max:0.50'],
            'settings.konsumsi_beras_per_jiwa' => ['required', 'numeric', 'min:0.1', 'max:5'],
            'settings.stok_awal_per_posko' => ['required', 'numeric', 'min:1', 'max:10000'],
            'settings.kecepatan_truk_banjir' => ['required', 'numeric', 'min:5', 'max:120'],
            'settings.batas_tma_maks_cm' => ['required', 'numeric', 'min:10', 'max:1000'],
            'settings.bobot_rw_kerusakan' => ['required', 'numeric', 'min:0', 'max:1'],
            'settings.bobot_tma_kerusakan' => ['required', 'numeric', 'min:0', 'max:1'],
        ]);

        $sumC2 = (float) $validated['settings']['bobot_rw_kerusakan'] + (float) $validated['settings']['bobot_tma_kerusakan'];
        if (abs($sumC2 - 1.0) > 0.001) {
            return redirect()
                ->route('kloter.index')
                ->withInput()
                ->withErrors([
                    'settings.bobot_rw_kerusakan' => 'Jumlah Bobot RW Terdampak + Bobot TMA pada rumus C2 harus sama dengan 1,00 (saat ini: ' . number_format($sumC2, 2, ',', '.') . ').',
                ]);
        }

        foreach ($validated['settings'] as $key => $value) {
            PengaturanSpk::setValue($key, $value);
        }

        return redirect()
            ->route('kloter.index')
            ->with('success', 'Pengaturan parameter operasional BPBD & konfigurasi metode SPK berhasil disimpan.');
    }

    public function resetPengaturan(): RedirectResponse
    {
        $this->resetService->resetPengaturan();

        return redirect()
            ->route('kloter.index')
            ->with('success', 'Pengaturan parameter operasional & standar BNPB berhasil dikembalikan ke default.');
    }

    private function validateKloter(Request $request, ?KloterPrioritas $kloter = null): array
    {
        $validated = $request->validate([
            'urutan' => ['required', 'integer', 'min:1', 'max:20'],
            'kode' => ['required', 'string', 'max:30', Rule::unique('kloter_prioritas', 'kode')->ignore($kloter?->id)],
            'nama' => ['required', 'string', 'max:150'],
            'batas_bawah' => ['required', 'numeric', 'min:0', 'max:100'],
            'batas_atas' => ['nullable', 'numeric', 'min:0', 'max:100', 'gt:batas_bawah'],
            'warna' => ['required', Rule::in(array_keys(KloterPrioritas::warnaOptions()))],
            'rekomendasi_aksi' => ['required', 'string', 'max:500'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'batas_atas.gt' => 'Batas atas persen harus lebih besar dari batas bawah persen.',
        ]);

        $validated['kode'] = strtoupper(trim($validated['kode']));
        $validated['is_active'] = $request->boolean('is_active', true);

        return $validated;
    }
}
