<?php

namespace App\Http\Controllers;

use App\Models\Alternatif;
use App\Models\AlternatifNilai;
use App\Models\Kriteria;
use App\Models\OperasiBencana;
use App\Models\PengaturanSpk;
use App\Services\ScaleConverterService;
use App\Services\SpkDefaultResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PoskoController extends Controller
{
    public function __construct(
        private readonly ScaleConverterService $converterService,
        private readonly SpkDefaultResetService $resetService,
    ) {
    }

    public function index(Request $request): View
    {
        $operasis = OperasiBencana::terbaru()->withCount('alternatifs')->get();
        $operasi = OperasiBencana::resolveActive($request->integer('operasi_id') ?: null);

        $search = trim((string) $request->input('q', ''));
        $kotaFilter = trim((string) $request->input('kota', ''));
        $statusFilter = trim((string) $request->input('status_distribusi', ''));

        $kriterias = Kriteria::aktif()->with('subKriterias')->get();

        $query = Alternatif::query()
            ->when($operasi, fn ($q) => $q->where('operasi_bencana_id', $operasi->id))
            ->with('nilais')
            ->orderByRaw('LENGTH(kode), kode');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('kode', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%")
                    ->orWhere('kecamatan', 'like', "%{$search}%")
                    ->orWhere('kota_kabupaten', 'like', "%{$search}%");
            });
        }

        if ($kotaFilter !== '') {
            $query->where('kota_kabupaten', $kotaFilter);
        }

        if (in_array($statusFilter, [Alternatif::STATUS_MENUNGGU, Alternatif::STATUS_DIKIRIM, Alternatif::STATUS_TERSUPLAI], true)) {
            $query->where('status_distribusi', $statusFilter);
        }

        $alternatifs = $query->get();

        $scalePreview = [];
        $missingByKriteria = [];

        foreach ($alternatifs as $alt) {
            foreach ($kriterias as $k) {
                $raw = $alt->getNilaiUntukKriteria($k->id);
                if ($raw === null) {
                    if ($alt->is_active) {
                        $missingByKriteria[$k->id]['kriteria'] = $k;
                        $missingByKriteria[$k->id]['count'] = ($missingByKriteria[$k->id]['count'] ?? 0) + 1;
                    }
                    $scalePreview[$alt->id][$k->id] = null;
                } else {
                    $sub = $this->converterService->convert($k, $raw);
                    $scalePreview[$alt->id][$k->id] = [
                        'raw' => $raw,
                        'skala' => $sub?->nilai_skala,
                        'label' => $sub?->label,
                    ];
                }
            }
        }

        $kotaOptions = Alternatif::query()
            ->when($operasi, fn ($q) => $q->where('operasi_bencana_id', $operasi->id))
            ->whereNotNull('kota_kabupaten')
            ->where('kota_kabupaten', '!=', '')
            ->distinct()
            ->orderBy('kota_kabupaten')
            ->pluck('kota_kabupaten');

        $totalPengungsi = $alternatifs->where('is_active', true)->sum('jumlah_pengungsi');
        $totalPoskoAktif = $alternatifs->where('is_active', true)->sum('jumlah_posko');

        return view('posko.index', [
            'operasis' => $operasis,
            'operasi' => $operasi,
            'alternatifs' => $alternatifs,
            'kriterias' => $kriterias,
            'search' => $search,
            'kotaFilter' => $kotaFilter,
            'statusFilter' => $statusFilter,
            'kotaOptions' => $kotaOptions,
            'scalePreview' => $scalePreview,
            'missingByKriteria' => array_values($missingByKriteria),
            'totalPengungsi' => $totalPengungsi,
            'totalPoskoAktif' => $totalPoskoAktif,
        ]);
    }

    public function create(Request $request): View
    {
        $operasis = OperasiBencana::terbaru()->get();
        $operasi = OperasiBencana::resolveActive($request->integer('operasi_id') ?: null);
        $kriterias = Kriteria::aktif()->with('subKriterias')->get();
        $suggestedKode = $operasi ? $this->nextAvailableKode($operasi->id) : 'A1';
        $settings = PengaturanSpk::allAsMap();

        return view('posko.form', [
            'operasis' => $operasis,
            'operasi' => $operasi,
            'alternatif' => new Alternatif([
                'operasi_bencana_id' => $operasi?->id,
                'kode' => $suggestedKode,
                'jumlah_posko' => 1,
                'jumlah_pengungsi' => 0,
                'is_active' => true,
            ]),
            'kriterias' => $kriterias,
            'existingNilai' => [],
            'settings' => $settings,
            'scaleRulesJson' => $this->buildScaleRulesPayload($kriterias),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $kriterias = Kriteria::aktif()->get();
        $validated = $this->validateAlternatif($request, $kriterias);
        $operasi = OperasiBencana::findOrFail($validated['operasi_bencana_id']);
        $stokPerPosko = (float) PengaturanSpk::getValue('stok_awal_per_posko', 75);

        $alt = DB::transaction(function () use ($validated, $kriterias, $operasi, $stokPerPosko, $request) {
            $jmlPosko = (int) ($validated['jumlah_posko'] ?? 1);
            $alt = Alternatif::create([
                'operasi_bencana_id' => $operasi->id,
                'dataset' => $operasi->kode,
                'kode' => strtoupper(trim($validated['kode'])),
                'nama' => trim($validated['nama']),
                'kecamatan' => $validated['kecamatan'] ?? null,
                'kota_kabupaten' => $validated['kota_kabupaten'] ?? null,
                'jumlah_pengungsi' => (int) ($validated['jumlah_pengungsi'] ?? 0),
                'jumlah_posko' => $jmlPosko,
                'stok_beras_kg' => $validated['stok_beras_kg'] !== null && $validated['stok_beras_kg'] !== ''
                    ? (float) $validated['stok_beras_kg']
                    : ($jmlPosko * $stokPerPosko),
                'tma_maks_cm' => $validated['tma_maks_cm'] ?? null,
                'rw_terdampak' => $validated['rw_terdampak'] ?? null,
                'total_rw' => $validated['total_rw'] ?? null,
                'jarak_km' => $validated['jarak_km'] ?? null,
                'catatan' => $validated['catatan'] ?? null,
                'is_active' => $request->boolean('is_active', true),
                'status_distribusi' => Alternatif::STATUS_MENUNGGU,
            ]);

            foreach ($kriterias as $k) {
                $raw = $validated['nilai'][$k->id] ?? null;
                if ($raw !== null && $raw !== '') {
                    AlternatifNilai::create([
                        'alternatif_id' => $alt->id,
                        'kriteria_id' => $k->id,
                        'nilai_mentah' => (float) $raw,
                    ]);
                }
            }

            return $alt;
        });

        session(['active_operasi_id' => $operasi->id]);

        if ($request->input('after_save') === 'aras') {
            return redirect()
                ->route('aras.index', ['operasi_id' => $operasi->id])
                ->with('success', "Laporan posko {$alt->kode} ({$alt->nama}) berhasil dicatat dan langsung masuk peringkat prioritas distribusi.");
        }

        return redirect()
            ->route('posko.index', ['operasi_id' => $operasi->id])
            ->with('success', "Laporan posko {$alt->kode} ({$alt->nama}) berhasil ditambahkan pada {$operasi->kode}.");
    }

    public function edit(Alternatif $posko): View
    {
        $posko->load('nilais');
        $operasis = OperasiBencana::terbaru()->get();
        $operasi = $posko->operasi ?? OperasiBencana::resolveActive();
        $kriterias = Kriteria::aktif()->with('subKriterias')->get();
        $existingNilai = $posko->nilais->pluck('nilai_mentah', 'kriteria_id')->all();
        $settings = PengaturanSpk::allAsMap();

        return view('posko.form', [
            'operasis' => $operasis,
            'operasi' => $operasi,
            'alternatif' => $posko,
            'kriterias' => $kriterias,
            'existingNilai' => $existingNilai,
            'settings' => $settings,
            'scaleRulesJson' => $this->buildScaleRulesPayload($kriterias),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Alternatif $posko): RedirectResponse
    {
        $kriterias = Kriteria::aktif()->get();
        $validated = $this->validateAlternatif($request, $kriterias, $posko);
        $operasi = OperasiBencana::findOrFail($validated['operasi_bencana_id']);

        DB::transaction(function () use ($posko, $validated, $kriterias, $operasi, $request) {
            $posko->update([
                'operasi_bencana_id' => $operasi->id,
                'dataset' => $operasi->kode,
                'kode' => strtoupper(trim($validated['kode'])),
                'nama' => trim($validated['nama']),
                'kecamatan' => $validated['kecamatan'] ?? null,
                'kota_kabupaten' => $validated['kota_kabupaten'] ?? null,
                'jumlah_pengungsi' => (int) ($validated['jumlah_pengungsi'] ?? 0),
                'jumlah_posko' => (int) ($validated['jumlah_posko'] ?? 1),
                'stok_beras_kg' => $validated['stok_beras_kg'] !== null && $validated['stok_beras_kg'] !== ''
                    ? (float) $validated['stok_beras_kg']
                    : $posko->stok_beras_kg,
                'tma_maks_cm' => $validated['tma_maks_cm'] ?? null,
                'rw_terdampak' => $validated['rw_terdampak'] ?? null,
                'total_rw' => $validated['total_rw'] ?? null,
                'jarak_km' => $validated['jarak_km'] ?? null,
                'catatan' => $validated['catatan'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ]);

            foreach ($kriterias as $k) {
                $raw = $validated['nilai'][$k->id] ?? null;
                if ($raw !== null && $raw !== '') {
                    AlternatifNilai::updateOrCreate(
                        ['alternatif_id' => $posko->id, 'kriteria_id' => $k->id],
                        ['nilai_mentah' => (float) $raw]
                    );
                } else {
                    AlternatifNilai::where('alternatif_id', $posko->id)
                        ->where('kriteria_id', $k->id)
                        ->delete();
                }
            }
        });

        return redirect()
            ->route('posko.index', ['operasi_id' => $operasi->id])
            ->with('success', "Data kaji cepat {$posko->kode} ({$posko->nama}) berhasil diperbarui.");
    }

    public function toggleActive(Alternatif $posko): RedirectResponse
    {
        $posko->update(['is_active' => ! $posko->is_active]);
        $status = $posko->is_active ? 'diaktifkan kembali dalam prioritas distribusi' : 'dikecualikan sementara dari prioritas distribusi';

        return redirect()
            ->route('posko.index', ['operasi_id' => $posko->operasi_bencana_id])
            ->with('success', "{$posko->kode} ({$posko->nama}) {$status}.");
    }

    public function destroy(Alternatif $posko): RedirectResponse
    {
        $operasiId = $posko->operasi_bencana_id;
        $label = "{$posko->kode} ({$posko->nama})";
        $posko->delete();

        return redirect()
            ->route('posko.index', ['operasi_id' => $operasiId])
            ->with('success', "Data posko {$label} berhasil dihapus.");
    }

    public function bulkFillForm(Request $request, Kriteria $kriterium): View
    {
        $operasi = OperasiBencana::resolveActive($request->integer('operasi_id') ?: null);
        $kriterium->load('subKriterias');

        $alternatifs = Alternatif::query()
            ->when($operasi, fn ($q) => $q->where('operasi_bencana_id', $operasi->id))
            ->with(['nilais' => fn ($q) => $q->where('kriteria_id', $kriterium->id)])
            ->orderByRaw('LENGTH(kode), kode')
            ->get();

        return view('posko.bulk-fill', [
            'kriteria' => $kriterium,
            'operasi' => $operasi,
            'alternatifs' => $alternatifs,
        ]);
    }

    public function bulkFillStore(Request $request, Kriteria $kriterium): RedirectResponse
    {
        $operasiId = $request->integer('operasi_id') ?: null;
        $validated = $request->validate([
            'values' => ['required', 'array'],
            'values.*' => ['nullable', 'numeric'],
        ]);

        $saved = 0;
        DB::transaction(function () use ($validated, $kriterium, &$saved) {
            foreach ($validated['values'] as $altId => $rawVal) {
                $altIdInt = (int) $altId;
                if ($rawVal !== null && $rawVal !== '') {
                    AlternatifNilai::updateOrCreate(
                        ['alternatif_id' => $altIdInt, 'kriteria_id' => $kriterium->id],
                        ['nilai_mentah' => (float) $rawVal]
                    );
                    $saved++;
                }
            }
        });

        return redirect()
            ->route('posko.index', ['operasi_id' => $operasiId])
            ->with('success', "Berhasil memperbarui nilai {$kriterium->kode} ({$kriterium->nama}) untuk {$saved} lokasi.");
    }

    public function downloadTemplate(): StreamedResponse
    {
        $kriterias = Kriteria::aktif()->get();
        $headers = array_merge(
            ['kode', 'nama', 'kecamatan', 'kota_kabupaten', 'jumlah_pengungsi', 'jumlah_posko', 'tma_maks_cm', 'rw_terdampak', 'total_rw', 'jarak_km'],
            $kriterias->pluck('kode')->all()
        );

        $sampleRow = ['A1', 'Kel. Bukit Duri', 'Tebet', 'Jakarta Selatan', '320', '2', '120', '3', '10', '20.5'];
        foreach ($kriterias as $k) {
            $sampleRow[] = match ($k->kode) {
                'C1' => '85',
                'C2' => '55.0',
                'C3' => '1.17',
                'C4' => '44',
                default => '50',
            };
        }

        return response()->streamDownload(function () use ($headers, $sampleRow) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            fputcsv($out, $sampleRow);
            fclose($out);
        }, 'template_kaji_cepat_posko_bpbd.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importCsv(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'operasi_bencana_id' => ['required', 'exists:operasi_bencanas,id'],
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:4096'],
            'replace_existing' => ['nullable', 'boolean'],
        ]);

        $operasi = OperasiBencana::findOrFail($validated['operasi_bencana_id']);
        $stokPerPosko = (float) PengaturanSpk::getValue('stok_awal_per_posko', 75);

        $path = $request->file('csv_file')->getRealPath();
        $content = file_get_contents($path);
        if ($content === false || trim($content) === '') {
            return back()->withErrors(['csv_file' => 'File CSV kosong atau tidak bisa dibaca.']);
        }

        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = preg_split("/\r\n|\n|\r/", trim($content));
        if (count($lines) < 2) {
            return back()->withErrors(['csv_file' => 'File CSV harus memiliki baris header dan minimal 1 baris data.']);
        }

        $delimiter = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv($lines[0], $delimiter));

        $kriterias = Kriteria::aktif()->get();
        $kriteriaColIndex = [];
        foreach ($kriterias as $k) {
            $codeLower = strtolower($k->kode);
            foreach ($headers as $idx => $h) {
                if ($h === $codeLower || str_starts_with($h, $codeLower . '_')) {
                    $kriteriaColIndex[$k->id] = $idx;
                    break;
                }
            }
        }

        $findCol = static function (array $candidates) use ($headers): ?int {
            foreach ($candidates as $cand) {
                $pos = array_search($cand, $headers, true);
                if ($pos !== false) {
                    return $pos;
                }
            }

            return null;
        };

        $colKode = $findCol(['kode', 'code']);
        $colNama = $findCol(['nama', 'kelurahan', 'alternatif_kelurahan', 'nama_posko', 'posko']);
        if ($colNama === null) {
            return back()->withErrors(['csv_file' => 'Kolom nama/kelurahan tidak ditemukan pada header CSV. Gunakan Template CSV BPBD.']);
        }

        $colKec = $findCol(['kecamatan']);
        $colKota = $findCol(['kota_kabupaten', 'kota_administrasi', 'kota']);
        $colPeng = $findCol(['jumlah_pengungsi', 'pengungsi']);
        $colPosko = $findCol(['jumlah_posko', 'posko_aktif']);
        $colTma = $findCol(['tma_maks_cm', 'tma']);
        $colRw = $findCol(['rw_terdampak']);
        $colTotalRw = $findCol(['total_rw', 'total_rw_2025']);
        $colJarak = $findCol(['jarak_km', 'jarak_osrm_gudang_bpbd_km']);

        $imported = 0;

        DB::transaction(function () use (
            $lines, $delimiter, $operasi, $stokPerPosko, $request, $colKode, $colNama, $colKec, $colKota,
            $colPeng, $colPosko, $colTma, $colRw, $colTotalRw, $colJarak, $kriteriaColIndex, &$imported
        ) {
            if ($request->boolean('replace_existing')) {
                Alternatif::where('operasi_bencana_id', $operasi->id)->delete();
            }

            for ($i = 1; $i < count($lines); $i++) {
                if (trim($lines[$i]) === '') {
                    continue;
                }
                $cols = str_getcsv($lines[$i], $delimiter);
                $nama = trim((string) ($cols[$colNama] ?? ''));
                if ($nama === '') {
                    continue;
                }

                $kode = $colKode !== null && trim((string) ($cols[$colKode] ?? '')) !== ''
                    ? strtoupper(trim((string) $cols[$colKode]))
                    : 'A' . $i;

                if ($kode === 'A0') {
                    continue;
                }

                $jmlPosko = $colPosko !== null && is_numeric($cols[$colPosko] ?? null) ? max(1, (int) $cols[$colPosko]) : 1;

                $alt = Alternatif::updateOrCreate(
                    ['operasi_bencana_id' => $operasi->id, 'kode' => $kode],
                    [
                        'dataset' => $operasi->kode,
                        'nama' => $nama,
                        'kecamatan' => $colKec !== null ? trim((string) ($cols[$colKec] ?? '')) : null,
                        'kota_kabupaten' => $colKota !== null ? str_replace('Kota Adm. ', '', trim((string) ($cols[$colKota] ?? ''))) : null,
                        'jumlah_pengungsi' => $colPeng !== null && is_numeric($cols[$colPeng] ?? null) ? (int) $cols[$colPeng] : 0,
                        'jumlah_posko' => $jmlPosko,
                        'stok_beras_kg' => $jmlPosko * $stokPerPosko,
                        'tma_maks_cm' => $colTma !== null && is_numeric($cols[$colTma] ?? null) ? (int) $cols[$colTma] : null,
                        'rw_terdampak' => $colRw !== null && is_numeric($cols[$colRw] ?? null) ? (int) $cols[$colRw] : null,
                        'total_rw' => $colTotalRw !== null && is_numeric($cols[$colTotalRw] ?? null) ? (int) $cols[$colTotalRw] : null,
                        'jarak_km' => $colJarak !== null && is_numeric($cols[$colJarak] ?? null) ? (float) $cols[$colJarak] : null,
                        'is_active' => true,
                    ]
                );

                foreach ($kriteriaColIndex as $kId => $cIdx) {
                    $rawStr = str_replace(',', '.', trim((string) ($cols[$cIdx] ?? '')));
                    if ($rawStr !== '' && is_numeric($rawStr)) {
                        AlternatifNilai::updateOrCreate(
                            ['alternatif_id' => $alt->id, 'kriteria_id' => $kId],
                            ['nilai_mentah' => (float) $rawStr]
                        );
                    }
                }

                $imported++;
            }
        });

        return redirect()
            ->route('posko.index', ['operasi_id' => $operasi->id])
            ->with('success', "Impor CSV selesai: {$imported} laporan posko berhasil dimuat ke operasi {$operasi->kode}.");
    }

    public function resetDataset(): RedirectResponse
    {
        $operasi = $this->resetService->resetOperasiDefault();
        session(['active_operasi_id' => $operasi->id]);

        return redirect()
            ->route('posko.index', ['operasi_id' => $operasi->id])
            ->with('success', "Data operasi {$operasi->kode} berhasil dipulihkan ke data kaji cepat awal BPBD DKI Jakarta (34 kelurahan).");
    }

    private function validateAlternatif(Request $request, $kriterias, ?Alternatif $ignore = null): array
    {
        $operasiId = $request->integer('operasi_bencana_id');

        $rules = [
            'operasi_bencana_id' => ['required', 'exists:operasi_bencanas,id'],
            'kode' => [
                'required', 'string', 'max:24', 'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('alternatifs', 'kode')
                    ->where(fn ($q) => $q->where('operasi_bencana_id', $operasiId))
                    ->ignore($ignore?->id),
            ],
            'nama' => ['required', 'string', 'max:150'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kota_kabupaten' => ['nullable', 'string', 'max:100'],
            'jumlah_pengungsi' => ['nullable', 'integer', 'min:0', 'max:500000'],
            'jumlah_posko' => ['nullable', 'integer', 'min:1', 'max:500'],
            'stok_beras_kg' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'tma_maks_cm' => ['nullable', 'integer', 'min:0', 'max:2000'],
            'rw_terdampak' => ['nullable', 'integer', 'min:0', 'max:500'],
            'total_rw' => ['nullable', 'integer', 'min:1', 'max:500'],
            'jarak_km' => ['nullable', 'numeric', 'min:0', 'max:2000'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'nilai' => ['nullable', 'array'],
        ];

        foreach ($kriterias as $k) {
            $rules["nilai.{$k->id}"] = ['required', 'numeric', 'min:0'];
        }

        $messages = [
            'kode.unique' => 'Kode posko tersebut sudah terdaftar pada operasi ini.',
            'kode.regex' => 'Kode posko hanya boleh berisi huruf, angka, tanda hubung, atau garis bawah (contoh: A35).',
        ];
        foreach ($kriterias as $k) {
            $messages["nilai.{$k->id}.required"] = "Nilai lapangan untuk {$k->kode} ({$k->nama}) wajib diisi.";
        }

        return $request->validate($rules, $messages);
    }

    private function nextAvailableKode(int $operasiId): string
    {
        $existing = Alternatif::where('operasi_bencana_id', $operasiId)
            ->pluck('kode')
            ->map(fn ($c) => strtoupper((string) $c))
            ->all();
        $num = count($existing) + 1;
        while (in_array('A' . $num, $existing, true)) {
            $num++;
        }

        return 'A' . $num;
    }

    private function buildScaleRulesPayload($kriterias): array
    {
        $payload = [];
        foreach ($kriterias as $k) {
            $payload[$k->id] = $k->subKriterias->map(fn ($s) => [
                'skala' => (int) $s->nilai_skala,
                'label' => $s->label,
                'operator' => $s->operator,
                'min' => $s->batas_bawah,
                'max' => $s->batas_atas,
                'sifat' => $k->sifat,
            ])->values()->all();
        }

        return $payload;
    }
}
