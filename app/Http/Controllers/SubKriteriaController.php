<?php

namespace App\Http\Controllers;

use App\Models\Kriteria;
use App\Models\SubKriteria;
use App\Services\ScaleConverterService;
use App\Services\SpkDefaultResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubKriteriaController extends Controller
{
    public function __construct(
        private readonly ScaleConverterService $converterService,
        private readonly SpkDefaultResetService $resetService,
    ) {
    }

    public function index(Request $request): View
    {
        $kriterias = Kriteria::terurut()->with('subKriterias')->get();
        $selectedKriteriaId = $request->integer('kriteria_id') ?: null;

        $filteredKriterias = $selectedKriteriaId
            ? $kriterias->where('id', $selectedKriteriaId)->values()
            : $kriterias;

        // Simulator konversi lapangan -> skala 1-5 (dinamis untuk berapa pun jumlah kriteria aktif)
        $simInput = $request->input('sim', []);
        $simResults = [];
        $hasSim = ! empty($simInput);

        if ($hasSim) {
            foreach ($kriterias->where('is_active', true) as $k) {
                $raw = $simInput[$k->id] ?? null;
                if ($raw !== null && $raw !== '' && is_numeric($raw)) {
                    $matched = $this->converterService->convert($k, (float) $raw);
                    $simResults[$k->id] = [
                        'raw' => (float) $raw,
                        'matched' => $matched,
                    ];
                }
            }
        }

        return view('sub-kriteria.index', compact(
            'kriterias',
            'filteredKriterias',
            'selectedKriteriaId',
            'simInput',
            'simResults',
            'hasSim',
        ));
    }

    public function create(Request $request): View
    {
        $kriterias = Kriteria::terurut()->get();
        $defaultKriteriaId = $request->integer('kriteria_id') ?: ($kriterias->first()?->id);

        $nextSkala = 1;
        if ($defaultKriteriaId) {
            $used = SubKriteria::where('kriteria_id', $defaultKriteriaId)->pluck('nilai_skala')->all();
            for ($s = 1; $s <= 5; $s++) {
                if (! in_array($s, $used, true)) {
                    $nextSkala = $s;
                    break;
                }
            }
        }

        return view('sub-kriteria.form', [
            'subKriteria' => new SubKriteria([
                'kriteria_id' => $defaultKriteriaId,
                'nilai_skala' => $nextSkala,
                'operator' => 'between',
                'warna' => 'sky',
            ]),
            'kriterias' => $kriterias,
            'operatorOptions' => SubKriteria::operatorOptions(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateSubKriteria($request);
        $sub = SubKriteria::create($data);

        return redirect()
            ->route('sub-kriteria.index', ['kriteria_id' => $sub->kriteria_id])
            ->with('success', "Parameter Skala {$sub->nilai_skala} ({$sub->label}) berhasil ditambahkan.");
    }

    public function edit(SubKriteria $subKriterium): View
    {
        $kriterias = Kriteria::terurut()->get();

        return view('sub-kriteria.form', [
            'subKriteria' => $subKriterium,
            'kriterias' => $kriterias,
            'operatorOptions' => SubKriteria::operatorOptions(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, SubKriteria $subKriterium): RedirectResponse
    {
        $data = $this->validateSubKriteria($request);
        $subKriterium->update($data);

        return redirect()
            ->route('sub-kriteria.index', ['kriteria_id' => $subKriterium->kriteria_id])
            ->with('success', "Parameter Skala {$subKriterium->nilai_skala} ({$subKriterium->label}) berhasil diperbarui.");
    }

    public function destroy(SubKriteria $subKriterium): RedirectResponse
    {
        $kriteriaId = $subKriterium->kriteria_id;
        $label = "Skala {$subKriterium->nilai_skala} ({$subKriterium->label})";
        $subKriterium->delete();

        return redirect()
            ->route('sub-kriteria.index', ['kriteria_id' => $kriteriaId])
            ->with('success', "Parameter {$label} berhasil dihapus.");
    }

    /**
     * Generate 5 template skala (1-5) sekaligus untuk kriteria baru / belum lengkap.
     */
    public function generateTemplate(Kriteria $kriterium): RedirectResponse
    {
        DB::transaction(function () use ($kriterium) {
            $kriterium->subKriterias()->delete();
            $this->resetService->createDefaultScaleTemplateForKriteria($kriterium);
        });

        return redirect()
            ->route('sub-kriteria.bulk-edit', $kriterium)
            ->with('success', "Template 5 rentang skala (1–5) untuk {$kriterium->kode} ({$kriterium->nama}) berhasil dibuat. Silakan sesuaikan batas angkanya di bawah ini.");
    }

    /**
     * Halaman edit massal semua skala (1-5) milik 1 kriteria sekaligus dalam 1 form.
     */
    public function bulkEdit(Kriteria $kriterium): View
    {
        $kriterium->load('subKriterias');
        $bySkala = $kriterium->subKriterias->keyBy('nilai_skala');

        $isBenefit = $kriterium->sifat === 'benefit';
        $defaultColors = $isBenefit
            ? [1 => 'emerald', 2 => 'sky', 3 => 'amber', 4 => 'orange', 5 => 'rose']
            : [1 => 'rose', 2 => 'orange', 3 => 'amber', 4 => 'sky', 5 => 'emerald'];
        $defaultLabels = $isBenefit
            ? [1 => 'Sangat Rendah', 2 => 'Rendah', 3 => 'Sedang', 4 => 'Tinggi', 5 => 'Sangat Tinggi (Darurat)']
            : [1 => 'Sangat Kritis', 2 => 'Kritis', 3 => 'Sedang', 4 => 'Cukup Aman', 5 => 'Aman'];

        $rows = [];
        for ($s = 1; $s <= 5; $s++) {
            $existing = $bySkala->get($s);
            $rows[$s] = [
                'nilai_skala' => $s,
                'label' => $existing?->label ?? $defaultLabels[$s],
                'operator' => $existing?->operator ?? ($s === 1 ? 'lte' : ($s === 5 ? 'gt' : 'gt_lte')),
                'batas_bawah' => $existing?->batas_bawah ?? ($s === 1 ? null : ($s - 1) * 20),
                'batas_atas' => $existing?->batas_atas ?? ($s === 5 ? null : $s * 20),
                'keterangan' => $existing?->keterangan ?? '',
                'warna' => $existing?->warna ?? $defaultColors[$s],
            ];
        }

        return view('sub-kriteria.bulk-edit', [
            'kriteria' => $kriterium,
            'rows' => $rows,
            'operatorOptions' => SubKriteria::operatorOptions(),
        ]);
    }

    public function bulkUpdate(Request $request, Kriteria $kriterium): RedirectResponse
    {
        $validated = $request->validate([
            'rows' => ['required', 'array', 'size:5'],
            'rows.*.nilai_skala' => ['required', 'integer', 'min:1', 'max:5'],
            'rows.*.label' => ['required', 'string', 'max:120'],
            'rows.*.operator' => ['required', Rule::in(['lt', 'lte', 'between', 'gt_lte', 'gte', 'gt'])],
            'rows.*.batas_bawah' => ['nullable', 'numeric'],
            'rows.*.batas_atas' => ['nullable', 'numeric'],
            'rows.*.keterangan' => ['nullable', 'string', 'max:150'],
            'rows.*.warna' => ['required', Rule::in(['emerald', 'sky', 'amber', 'orange', 'rose', 'slate'])],
        ]);

        $cleanRows = [];
        foreach ($validated['rows'] as $idx => $row) {
            $op = (string) $row['operator'];
            $bawah = isset($row['batas_bawah']) && $row['batas_bawah'] !== '' ? (float) $row['batas_bawah'] : null;
            $atas = isset($row['batas_atas']) && $row['batas_atas'] !== '' ? (float) $row['batas_atas'] : null;

            if (in_array($op, ['lt', 'lte'], true) && $atas === null) {
                return back()->withInput()->withErrors(["rows.{$idx}.batas_atas" => "Skala {$row['nilai_skala']}: Batas atas wajib diisi."]);
            }
            if (in_array($op, ['gt', 'gte'], true) && $bawah === null) {
                return back()->withInput()->withErrors(["rows.{$idx}.batas_bawah" => "Skala {$row['nilai_skala']}: Batas bawah wajib diisi."]);
            }
            if (in_array($op, ['between', 'gt_lte'], true)) {
                if ($bawah === null || $atas === null) {
                    return back()->withInput()->withErrors(["rows.{$idx}.batas_bawah" => "Skala {$row['nilai_skala']}: Batas bawah & batas atas wajib diisi."]);
                }
                if ($atas < $bawah) {
                    return back()->withInput()->withErrors(["rows.{$idx}.batas_atas" => "Skala {$row['nilai_skala']}: Batas atas harus ≥ batas bawah."]);
                }
            }

            $cleanRows[] = [
                'kriteria_id' => $kriterium->id,
                'nilai_skala' => (int) $row['nilai_skala'],
                'label' => trim((string) $row['label']),
                'operator' => $op,
                'batas_bawah' => in_array($op, ['lt', 'lte'], true) ? null : $bawah,
                'batas_atas' => in_array($op, ['gt', 'gte'], true) ? null : $atas,
                'keterangan' => ($row['keterangan'] ?? null) ?: null,
                'warna' => $row['warna'],
            ];
        }

        DB::transaction(function () use ($kriterium, $cleanRows) {
            $kriterium->subKriterias()->delete();
            foreach ($cleanRows as $r) {
                SubKriteria::create($r);
            }
        });

        return redirect()
            ->route('sub-kriteria.index', ['kriteria_id' => $kriterium->id])
            ->with('success', "Seluruh Skala 1–5 untuk kriteria {$kriterium->kode} ({$kriterium->nama}) berhasil disimpan sekaligus!");
    }

    public function reset(): RedirectResponse
    {
        $this->resetService->resetSubKriteriasOnly();

        return redirect()
            ->route('sub-kriteria.index')
            ->with('success', 'Seluruh parameter konversi Skala 1–5 (C1–C4) berhasil dikembalikan ke standar BNPB.');
    }

    private function validateSubKriteria(Request $request): array
    {
        $operator = (string) $request->input('operator');

        $rules = [
            'kriteria_id' => ['required', 'exists:kriterias,id'],
            'nilai_skala' => ['required', 'integer', 'min:1', 'max:5'],
            'label' => ['required', 'string', 'max:120'],
            'operator' => ['required', Rule::in(['lt', 'lte', 'between', 'gt_lte', 'gte', 'gt'])],
            'batas_bawah' => ['nullable', 'numeric'],
            'batas_atas' => ['nullable', 'numeric'],
            'keterangan' => ['nullable', 'string', 'max:150'],
            'warna' => ['required', Rule::in(['emerald', 'sky', 'amber', 'orange', 'rose', 'slate'])],
        ];

        if (in_array($operator, ['lt', 'lte'], true)) {
            $rules['batas_atas'][] = 'required';
        } elseif (in_array($operator, ['gt', 'gte'], true)) {
            $rules['batas_bawah'][] = 'required';
        } elseif (in_array($operator, ['between', 'gt_lte'], true)) {
            $rules['batas_bawah'][] = 'required';
            $rules['batas_atas'][] = 'required';
            $rules['batas_atas'][] = 'gte:batas_bawah';
        }

        $validated = $request->validate($rules, [
            'batas_atas.gte' => 'Batas atas harus lebih besar atau sama dengan batas bawah.',
            'batas_bawah.required' => 'Batas bawah wajib diisi untuk operator yang dipilih.',
            'batas_atas.required' => 'Batas atas wajib diisi untuk operator yang dipilih.',
        ]);

        if (in_array($operator, ['lt', 'lte'], true)) {
            $validated['batas_bawah'] = null;
        } elseif (in_array($operator, ['gt', 'gte'], true)) {
            $validated['batas_atas'] = null;
        }

        return $validated;
    }
}
