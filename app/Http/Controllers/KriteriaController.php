<?php

namespace App\Http\Controllers;

use App\Models\Kriteria;
use App\Models\PengaturanSpk;
use App\Models\SubKriteria;
use App\Services\AhpCalculatorService;
use App\Services\SpkDefaultResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KriteriaController extends Controller
{
    public const MAX_ACTIVE_KRITERIA = 15;

    public function __construct(
        private readonly AhpCalculatorService $ahpService,
        private readonly SpkDefaultResetService $resetService,
    ) {
    }

    public function index(): View
    {
        $kriterias = Kriteria::terurut()->withCount('subKriterias')->get();
        $ahp = $this->ahpService->calculate(false);
        $totalBobotEvn = $kriterias->where('is_active', true)->sum('bobot_evn');

        return view('kriteria.index', compact(
            'kriterias',
            'ahp',
            'totalBobotEvn',
        ));
    }

    public function create(): View
    {
        $nextUrutan = ((int) Kriteria::max('urutan')) + 1;
        $suggestedKode = $this->nextAvailableKode($nextUrutan);

        return view('kriteria.form', [
            'kriteria' => new Kriteria([
                'kode' => $suggestedKode,
                'sifat' => 'benefit',
                'urutan' => $nextUrutan,
                'is_active' => true,
                'bobot_manual' => 0,
            ]),
            'isEdit' => false,
            'operatorOptions' => SubKriteria::operatorOptions(),
            'quickPresets' => self::extraCriteriaPresets(),
            'activeCount' => Kriteria::aktif()->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $wantActive = $request->boolean('is_active', true);
        if ($wantActive && Kriteria::aktif()->count() >= self::MAX_ACTIVE_KRITERIA) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['is_active' => 'Maksimal ' . self::MAX_ACTIVE_KRITERIA . ' kriteria aktif sesuai batas Tabel Random Index (RI) Thomas L. Saaty. Nonaktifkan salah satu kriteria terlebih dahulu.']);
        }

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:16', 'regex:/^[A-Za-z0-9_-]+$/', 'unique:kriterias,kode'],
            'nama' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'sifat' => ['required', Rule::in(['benefit', 'cost'])],
            'satuan' => ['required', 'string', 'max:40'],
            'bobot_manual_persen' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'regulasi_acuan' => ['nullable', 'string', 'max:255'],
            'urutan' => ['required', 'integer', 'min:1', 'max:99'],
            'is_active' => ['nullable', 'boolean'],
            'scale_mode' => ['nullable', Rule::in(['auto', 'custom', 'none'])],
            'scales' => ['nullable', 'array'],
            'scales.*.nilai_skala' => ['required_with:scales', 'integer', 'min:1', 'max:5'],
            'scales.*.label' => ['required_with:scales', 'string', 'max:120'],
            'scales.*.operator' => ['required_with:scales', Rule::in(['lt', 'lte', 'between', 'gt_lte', 'gte', 'gt'])],
            'scales.*.batas_bawah' => ['nullable', 'numeric'],
            'scales.*.batas_atas' => ['nullable', 'numeric'],
            'scales.*.warna' => ['nullable', Rule::in(['emerald', 'sky', 'amber', 'orange', 'rose', 'slate'])],
        ], [
            'kode.regex' => 'Kode kriteria hanya boleh berisi huruf, angka, tanda hubung, atau garis bawah (contoh: C5).',
            'kode.unique' => 'Kode kriteria tersebut sudah digunakan.',
        ]);

        $scaleMode = $validated['scale_mode'] ?? 'auto';
        $customScales = [];

        if ($scaleMode === 'custom') {
            $rawScales = $validated['scales'] ?? [];
            foreach ($rawScales as $idx => $sc) {
                $op = (string) ($sc['operator'] ?? 'between');
                $bawah = isset($sc['batas_bawah']) && $sc['batas_bawah'] !== '' ? (float) $sc['batas_bawah'] : null;
                $atas = isset($sc['batas_atas']) && $sc['batas_atas'] !== '' ? (float) $sc['batas_atas'] : null;

                if (in_array($op, ['lt', 'lte'], true) && $atas === null) {
                    return back()->withInput()->withErrors(["scales.{$idx}.batas_atas" => "Skala {$sc['nilai_skala']}: Batas atas wajib diisi untuk operator {$op}."]);
                }
                if (in_array($op, ['gt', 'gte'], true) && $bawah === null) {
                    return back()->withInput()->withErrors(["scales.{$idx}.batas_bawah" => "Skala {$sc['nilai_skala']}: Batas bawah wajib diisi untuk operator {$op}."]);
                }
                if (in_array($op, ['between', 'gt_lte'], true)) {
                    if ($bawah === null || $atas === null) {
                        return back()->withInput()->withErrors(["scales.{$idx}.batas_bawah" => "Skala {$sc['nilai_skala']}: Batas bawah dan atas wajib diisi."]);
                    }
                    if ($atas < $bawah) {
                        return back()->withInput()->withErrors(["scales.{$idx}.batas_atas" => "Skala {$sc['nilai_skala']}: Batas atas tidak boleh lebih kecil dari batas bawah."]);
                    }
                }

                $customScales[] = [
                    'nilai_skala' => (int) $sc['nilai_skala'],
                    'label' => trim((string) $sc['label']),
                    'operator' => $op,
                    'batas_bawah' => in_array($op, ['lt', 'lte'], true) ? null : $bawah,
                    'batas_atas' => in_array($op, ['gt', 'gte'], true) ? null : $atas,
                    'warna' => $sc['warna'] ?? 'slate',
                    'keterangan' => null,
                ];
            }
        }

        $kriteria = DB::transaction(function () use ($validated, $wantActive, $scaleMode, $customScales) {
            $k = Kriteria::create([
                'kode' => strtoupper(trim($validated['kode'])),
                'nama' => trim($validated['nama']),
                'deskripsi' => $validated['deskripsi'] ?? null,
                'sifat' => $validated['sifat'],
                'satuan' => trim($validated['satuan']),
                'bobot_manual' => round(((float) ($validated['bobot_manual_persen'] ?? 0)) / 100, 6),
                'regulasi_acuan' => $validated['regulasi_acuan'] ?? null,
                'urutan' => (int) $validated['urutan'],
                'is_active' => $wantActive,
            ]);

            if ($scaleMode === 'auto') {
                $this->resetService->createDefaultScaleTemplateForKriteria($k);
            } elseif ($scaleMode === 'custom' && ! empty($customScales)) {
                foreach ($customScales as $row) {
                    SubKriteria::create(array_merge($row, ['kriteria_id' => $k->id]));
                }
            }

            return $k;
        });

        $ahp = $this->ahpService->calculate(true);
        $nNow = $ahp['n'];

        $msg = "Kriteria {$kriteria->kode} ({$kriteria->nama}) berhasil ditambahkan! Saat ini terdapat {$nNow} kriteria aktif (RI Saaty = " . number_format($ahp['ri'], 2, ',', '.') . ').';
        if ($scaleMode === 'auto') {
            $msg .= ' Template Skala 1–5 otomatis dibuat dan bisa disesuaikan di menu Skala Konversi.';
        }

        if ($request->input('after_save') === 'ahp') {
            return redirect()
                ->route('ahp.index')
                ->with('success', $msg . ' Silakan atur nilai perbandingan ' . $kriteria->kode . ' pada matriks AHP di bawah ini.');
        }

        return redirect()
            ->route('kriteria.index')
            ->with('success', $msg . ' Silakan lanjut ke menu Matriks AHP untuk mengatur bobot perbandingannya.');
    }

    public function edit(Kriteria $kriterium): View
    {
        return view('kriteria.form', [
            'kriteria' => $kriterium,
            'isEdit' => true,
            'operatorOptions' => SubKriteria::operatorOptions(),
            'quickPresets' => self::extraCriteriaPresets(),
            'activeCount' => Kriteria::aktif()->count(),
        ]);
    }

    public function update(Request $request, Kriteria $kriterium): RedirectResponse
    {
        $wantActive = $request->boolean('is_active');
        if ($wantActive && ! $kriterium->is_active && Kriteria::aktif()->count() >= self::MAX_ACTIVE_KRITERIA) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['is_active' => 'Maksimal ' . self::MAX_ACTIVE_KRITERIA . ' kriteria aktif sesuai Tabel RI Saaty.']);
        }

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:16', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('kriterias', 'kode')->ignore($kriterium->id)],
            'nama' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'sifat' => ['required', Rule::in(['benefit', 'cost'])],
            'satuan' => ['required', 'string', 'max:40'],
            'bobot_manual_persen' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'regulasi_acuan' => ['nullable', 'string', 'max:255'],
            'urutan' => ['required', 'integer', 'min:1', 'max:99'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $kriterium->update([
            'kode' => strtoupper(trim($validated['kode'])),
            'nama' => trim($validated['nama']),
            'deskripsi' => $validated['deskripsi'] ?? null,
            'sifat' => $validated['sifat'],
            'satuan' => trim($validated['satuan']),
            'bobot_manual' => round(((float) ($validated['bobot_manual_persen'] ?? 0)) / 100, 6),
            'regulasi_acuan' => $validated['regulasi_acuan'] ?? null,
            'urutan' => (int) $validated['urutan'],
            'is_active' => $wantActive,
        ]);

        $this->ahpService->calculate(true);

        return redirect()
            ->route('kriteria.index')
            ->with('success', "Kriteria {$kriterium->kode} ({$kriterium->nama}) berhasil diperbarui dan bobot EVN AHP telah dihitung ulang.");
    }

    public function toggleActive(Kriteria $kriterium): RedirectResponse
    {
        if (! $kriterium->is_active && Kriteria::aktif()->count() >= self::MAX_ACTIVE_KRITERIA) {
            return redirect()
                ->route('kriteria.index')
                ->with('warning', 'Maksimal ' . self::MAX_ACTIVE_KRITERIA . ' kriteria aktif diperbolehkan (sesuai batas Tabel RI Saaty n = 1..15).');
        }

        $kriterium->update(['is_active' => ! $kriterium->is_active]);
        $ahp = $this->ahpService->calculate(true);

        $status = $kriterium->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('kriteria.index')
            ->with('success', "Kriteria {$kriterium->kode} berhasil {$status} (kriteria aktif sekarang: n = {$ahp['n']}, RI = " . number_format($ahp['ri'], 2, ',', '.') . ').');
    }

    public function destroy(Kriteria $kriterium): RedirectResponse
    {
        $label = "{$kriterium->kode} ({$kriterium->nama})";
        $kriterium->delete();
        $ahp = $this->ahpService->calculate(true);

        return redirect()
            ->route('kriteria.index')
            ->with('success', "Kriteria {$label} beserta sub-kriteria dan pasangan AHP-nya telah dihapus (kriteria aktif sekarang: n = {$ahp['n']}).");
    }

    public function reset(): RedirectResponse
    {
        $this->resetService->resetKriteriaAndAhpAndSubKriteria();

        return redirect()
            ->route('kriteria.index')
            ->with('success', 'Kriteria C1–C4, Matriks AHP, dan Skala Konversi 1–5 berhasil dikembalikan ke standar BPBD DKI Jakarta.');
    }

    private function nextAvailableKode(int $start): string
    {
        $existing = Kriteria::pluck('kode')->map(fn ($c) => strtoupper((string) $c))->all();
        $num = max(1, $start);
        while (in_array('C' . $num, $existing, true)) {
            $num++;
        }

        return 'C' . $num;
    }

    /**
     * Preset contoh kriteria tambahan (C5+) untuk memudahkan pengujian > 4 kriteria.
     */
    public static function extraCriteriaPresets(): array
    {
        return [
            [
                'nama' => 'Ketersediaan Air Bersih Posko',
                'sifat' => 'cost',
                'satuan' => 'liter/jiwa',
                'regulasi_acuan' => 'Perka BNPB No. 7/2008 (Standar Minimal Air Bersih 7–15 L/jiwa/hari)',
                'deskripsi' => 'Jumlah pasokan air bersih layak minum yang tersedia per pengungsi per hari. Semakin sedikit pasokan, semakin darurat.',
            ],
            [
                'nama' => 'Durasi Lama Genangan Banjir',
                'sifat' => 'benefit',
                'satuan' => 'jam',
                'regulasi_acuan' => 'Pedoman Kaji Cepat TRC BPBD',
                'deskripsi' => 'Lamanya waktu permukiman terendam banjir secara terus-menerus. Semakin lama genangan, semakin besar kebutuhan bantuan darurat.',
            ],
            [
                'nama' => 'Tingkat Aksesibilitas / Isolasi Wilayah',
                'sifat' => 'benefit',
                'satuan' => 'skor',
                'regulasi_acuan' => 'Perban BNPB No. 4/2018 (Distribusi Logistik Darurat)',
                'deskripsi' => 'Tingkat keterisolasian lokasi akibat jalan terputus atau arus deras yang memerlukan perahu karet.',
            ],
            [
                'nama' => 'Jumlah Pengungsi Sakit / Butuh Obat',
                'sifat' => 'benefit',
                'satuan' => 'jiwa',
                'regulasi_acuan' => 'Permenkes No. 75/2019 (Penanggulangan Krisis Kesehatan)',
                'deskripsi' => 'Jumlah warga di posko yang mengalami gangguan kesehatan pascabanjir (ISPA, diare, demam, luka) dan membutuhkan obat-obatan.',
            ],
        ];
    }
}
