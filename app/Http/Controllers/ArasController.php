<?php

namespace App\Http\Controllers;

use App\Models\OperasiBencana;
use App\Models\PengaturanSpk;
use App\Services\ArasCalculatorService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArasController extends Controller
{
    public function __construct(private readonly ArasCalculatorService $arasService)
    {
    }

    public function index(Request $request): View
    {
        $operasis = OperasiBencana::terbaru()->withCount('alternatifs')->get();
        $operasi = OperasiBencana::resolveActive($request->integer('operasi_id') ?: null);

        $tab = (string) $request->input('tab', 'peringkat');
        if (! in_array($tab, ['peringkat', 'matriks'], true)) {
            $tab = 'peringkat';
        }

        $aras = $this->arasService->calculate($operasi);
        $settings = PengaturanSpk::allAsMap();

        $chartColorMap = [
            'rose' => '#dc2626',
            'amber' => '#d97706',
            'emerald' => '#059669',
            'sky' => '#0284c7',
            'indigo' => '#4f46e5',
            'slate' => '#52525b',
        ];

        $topSlice = array_slice($aras['rankings'], 0, 15);
        $topChart = [
            'labels' => array_map(fn ($r) => '#' . $r['rank'] . ' ' . $r['alternatif']->nama . ' (' . $r['alternatif']->kode . ')', $topSlice),
            'scores' => array_map(fn ($r) => round($r['score_percent'], 2), $topSlice),
            'colors' => array_map(fn ($r) => $chartColorMap[$r['kloter']?->warna ?? 'slate'] ?? '#52525b', $topSlice),
            'kloters' => array_map(fn ($r) => $r['kloter']?->kode ?? '-', $topSlice),
        ];

        $kloterChart = [
            'labels' => array_map(fn ($ks) => $ks['kloter']->kode, $aras['kloter_summary']),
            'pengungsi' => array_map(fn ($ks) => $ks['pengungsi'], $aras['kloter_summary']),
            'lokasi' => array_map(fn ($ks) => $ks['count'], $aras['kloter_summary']),
            'colors' => array_map(fn ($ks) => $chartColorMap[$ks['kloter']->warna ?? 'slate'] ?? '#52525b', $aras['kloter_summary']),
        ];

        $wilayahSummary = collect($aras['rankings'])
            ->groupBy(fn ($r) => $r['alternatif']->kota_kabupaten ?: 'Lainnya')
            ->map(function ($items, $kota) {
                return [
                    'kota' => $kota,
                    'lokasi' => $items->count(),
                    'pengungsi' => $items->sum(fn ($r) => $r['alternatif']->jumlah_pengungsi),
                    'avg_ki' => $items->avg('score_percent'),
                    'top_rank' => $items->min('rank'),
                ];
            })
            ->sortByDesc('pengungsi')
            ->values();

        return view('aras.index', compact(
            'operasis',
            'operasi',
            'aras',
            'settings',
            'tab',
            'topChart',
            'kloterChart',
            'wilayahSummary',
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $operasi = OperasiBencana::resolveActive($request->integer('operasi_id') ?: null);
        $aras = $this->arasService->calculate($operasi);
        $kriterias = $aras['kriterias'];

        $headers = ['Peringkat', 'Kode', 'Kelurahan_Posko', 'Kecamatan', 'Kota_Kabupaten', 'Pengungsi_Jiwa', 'Status_Distribusi'];
        foreach ($kriterias as $k) {
            $headers[] = "{$k->kode}_Mentah ({$k->satuan})";
            $headers[] = "Skala_{$k->kode}";
        }
        $headers = array_merge($headers, ['Fungsi_Optimum_Si', 'Utilitas_Ki', 'Skor_Kedaruratan_Persen', 'Klasifikasi_Kloter', 'Rekomendasi_Aksi_BPBD']);

        $slug = strtolower($operasi?->kode ?? 'bpbd');
        $filename = "prioritas_distribusi_{$slug}_" . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($headers, $aras, $kriterias) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);

            foreach ($aras['rankings'] as $r) {
                $alt = $r['alternatif'];
                $line = [
                    $r['rank'],
                    $alt->kode,
                    $alt->nama,
                    $alt->kecamatan ?? '',
                    $alt->kota_kabupaten ?? '',
                    $alt->jumlah_pengungsi,
                    $alt->status_distribusi_label,
                ];
                foreach ($kriterias as $k) {
                    $line[] = $r['raw'][$k->id] ?? '';
                    $line[] = $r['scales'][$k->id] ?? '';
                }
                $line[] = number_format($r['s_i'], 6, '.', '');
                $line[] = number_format($r['k_i'], 6, '.', '');
                $line[] = number_format($r['score_percent'], 2, '.', '');
                $line[] = $r['kloter']?->nama ?? '-';
                $line[] = $r['rekomendasi'];

                fputcsv($out, $line);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
