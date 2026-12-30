<?php

namespace App\Http\Controllers;

use App\Models\Alternatif;
use App\Models\AlternatifNilai;
use App\Models\Kriteria;
use App\Models\OperasiBencana;
use App\Models\PengaturanSpk;
use App\Models\PengirimanLogistik;
use App\Services\ArasCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PengirimanController extends Controller
{
    public function __construct(private readonly ArasCalculatorService $arasService)
    {
    }

    public function index(Request $request): View
    {
        $operasis = OperasiBencana::terbaru()->get();
        $operasi = OperasiBencana::resolveActive($request->integer('operasi_id') ?: null);
        $statusFilter = (string) $request->input('status', '');
        $search = trim((string) $request->input('q', ''));

        $query = PengirimanLogistik::query()
            ->when($operasi, fn ($q) => $q->where('operasi_bencana_id', $operasi->id))
            ->with(['alternatif', 'operasi'])
            ->latest('waktu_berangkat')
            ->latest('id');

        if (in_array($statusFilter, [PengirimanLogistik::STATUS_PERJALANAN, PengirimanLogistik::STATUS_DITERIMA, PengirimanLogistik::STATUS_DIBATALKAN], true)) {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_spp', 'like', "%{$search}%")
                    ->orWhere('armada', 'like', "%{$search}%")
                    ->orWhere('penanggung_jawab', 'like', "%{$search}%")
                    ->orWhere('penerima_posko', 'like', "%{$search}%")
                    ->orWhereHas('alternatif', function ($aq) use ($search) {
                        $aq->where('nama', 'like', "%{$search}%")
                            ->orWhere('kode', 'like', "%{$search}%")
                            ->orWhere('kecamatan', 'like', "%{$search}%");
                    });
            });
        }

        $pengirimans = $query->get();

        // Ringkasan armada & logistik tersalurkan pada operasi aktif
        $allForOp = PengirimanLogistik::query()
            ->when($operasi, fn ($q) => $q->where('operasi_bencana_id', $operasi->id))
            ->get();

        $summary = [
            'dalam_perjalanan' => $allForOp->where('status', PengirimanLogistik::STATUS_PERJALANAN)->count(),
            'diterima' => $allForOp->where('status', PengirimanLogistik::STATUS_DITERIMA)->count(),
            'total_beras_kg' => (float) $allForOp->where('status', PengirimanLogistik::STATUS_DITERIMA)->sum('volume_beras_kg'),
            'beras_di_jalan_kg' => (float) $allForOp->where('status', PengirimanLogistik::STATUS_PERJALANAN)->sum('volume_beras_kg'),
            'total_paket_rentan' => (int) $allForOp->where('status', PengirimanLogistik::STATUS_DITERIMA)->sum('paket_rentan'),
        ];

        // Antrean 5 prioritas teratas yang masih menunggu pengiriman
        $aras = $operasi ? $this->arasService->calculate($operasi) : ['ready' => false, 'rankings' => []];
        $antreanPrioritas = $aras['ready']
            ? array_slice(
                array_values(array_filter(
                    $aras['rankings'],
                    fn ($r) => $r['alternatif']->status_distribusi !== Alternatif::STATUS_DIKIRIM
                )),
                0,
                5
            )
            : [];

        return view('pengiriman.index', compact(
            'operasis',
            'operasi',
            'pengirimans',
            'statusFilter',
            'search',
            'summary',
            'antreanPrioritas',
        ));
    }

    public function create(Request $request): View
    {
        $operasi = OperasiBencana::resolveActive($request->integer('operasi_id') ?: null);
        $aras = $operasi ? $this->arasService->calculate($operasi) : ['ready' => false, 'rankings' => []];
        $konsumsi = (float) PengaturanSpk::getValue('konsumsi_beras_per_jiwa', 0.40);
        $c1Kriteria = Kriteria::where('kode', 'C1')->first();

        $selectedAltId = $request->integer('alternatif_id') ?: null;
        $selectedRankRow = null;
        if ($aras['ready'] && $selectedAltId) {
            foreach ($aras['rankings'] as $r) {
                if ($r['alternatif']->id === $selectedAltId) {
                    $selectedRankRow = $r;
                    break;
                }
            }
        }

        // Default rekomendasi volume berdasarkan Perka BNPB No. 23/2014 (buffer stock 3 hari)
        $selectedAlt = $selectedRankRow ? $selectedRankRow['alternatif'] : ($selectedAltId ? Alternatif::find($selectedAltId) : null);
        $rekomendasiBeras = $selectedAlt ? $selectedAlt->rekomendasiBerasKg($konsumsi, 3) : 250;
        $rekomendasiRentan = ($selectedAlt && $c1Kriteria)
            ? (int) round((float) ($selectedAlt->getNilaiUntukKriteria($c1Kriteria->id) ?? 0))
            : 0;
        $rekomendasiSembako = $selectedAlt ? max(10, (int) ceil($selectedAlt->jumlah_pengungsi / 4)) : 50;

        $alternatifs = $operasi
            ? Alternatif::aktif()->untukOperasi($operasi->id)->orderByRaw('LENGTH(kode), kode')->get()
            : collect();

        $rankingsByAltId = [];
        if ($aras['ready']) {
            foreach ($aras['rankings'] as $r) {
                $rankingsByAltId[$r['alternatif']->id] = [
                    'rank' => $r['rank'],
                    'score' => round($r['score_percent'], 2),
                    'kloter' => $r['kloter']?->kode ?? '-',
                    'beras_rek' => $r['alternatif']->rekomendasiBerasKg($konsumsi, 3),
                    'rentan_rek' => $c1Kriteria ? (int) round((float) ($r['raw'][$c1Kriteria->id] ?? 0)) : 0,
                    'sembako_rek' => max(10, (int) ceil($r['alternatif']->jumlah_pengungsi / 4)),
                ];
            }
        }

        return view('pengiriman.create', [
            'operasi' => $operasi,
            'alternatifs' => $alternatifs,
            'selectedAlt' => $selectedAlt,
            'selectedRankRow' => $selectedRankRow,
            'nomorSpp' => PengirimanLogistik::generateNomorSpp(),
            'rekomendasiBeras' => $rekomendasiBeras,
            'rekomendasiRentan' => $rekomendasiRentan,
            'rekomendasiSembako' => $rekomendasiSembako,
            'rankingsByAltId' => $rankingsByAltId,
            'settings' => PengaturanSpk::allAsMap(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'operasi_bencana_id' => ['required', 'exists:operasi_bencanas,id'],
            'alternatif_id' => ['required', 'exists:alternatifs,id'],
            'armada' => ['required', 'string', 'max:120'],
            'penanggung_jawab' => ['nullable', 'string', 'max:120'],
            'volume_beras_kg' => ['required', 'numeric', 'min:0', 'max:100000'],
            'paket_rentan' => ['required', 'integer', 'min:0', 'max:50000'],
            'paket_sembako' => ['required', 'integer', 'min:0', 'max:50000'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $operasi = OperasiBencana::findOrFail($validated['operasi_bencana_id']);
        $alt = Alternatif::findOrFail($validated['alternatif_id']);

        // Snapshot skor ARAS & Kloter saat pemberangkatan armada
        $aras = $this->arasService->calculate($operasi);
        $kloterKode = null;
        $skorSaatKirim = null;
        if ($aras['ready']) {
            foreach ($aras['rankings'] as $r) {
                if ($r['alternatif']->id === $alt->id) {
                    $kloterKode = $r['kloter']?->kode;
                    $skorSaatKirim = round($r['score_percent'], 2);
                    break;
                }
            }
        }

        $c3Kriteria = Kriteria::where('kode', 'C3')->first();
        $c3SaatIni = $c3Kriteria ? $alt->getNilaiUntukKriteria($c3Kriteria->id) : null;

        $pengiriman = DB::transaction(function () use ($validated, $alt, $kloterKode, $skorSaatKirim, $c3SaatIni) {
            $p = PengirimanLogistik::create([
                'nomor_spp' => PengirimanLogistik::generateNomorSpp(),
                'operasi_bencana_id' => (int) $validated['operasi_bencana_id'],
                'alternatif_id' => $alt->id,
                'kloter_kode' => $kloterKode,
                'skor_aras_saat_kirim' => $skorSaatKirim,
                'armada' => trim($validated['armada']),
                'penanggung_jawab' => $validated['penanggung_jawab'] ?? null,
                'volume_beras_kg' => (float) $validated['volume_beras_kg'],
                'paket_rentan' => (int) $validated['paket_rentan'],
                'paket_sembako' => (int) $validated['paket_sembako'],
                'status' => PengirimanLogistik::STATUS_PERJALANAN,
                'waktu_berangkat' => now(),
                'c3_sebelum' => $c3SaatIni,
                'catatan' => $validated['catatan'] ?? null,
            ]);

            $alt->update(['status_distribusi' => Alternatif::STATUS_DIKIRIM]);

            return $p;
        });

        return redirect()
            ->route('pengiriman.show', $pengiriman)
            ->with('success', "Armada diberangkatkan! Surat Perintah Pengiriman {$pengiriman->nomor_spp} untuk {$alt->nama} berhasil diterbitkan.");
    }

    /**
     * Tampilan detail & cetak Surat Perintah Pengiriman (SPP / Manifest Armada BPBD).
     */
    public function show(PengirimanLogistik $pengiriman): View
    {
        $pengiriman->load(['alternatif', 'operasi']);
        $settings = PengaturanSpk::allAsMap();

        return view('pengiriman.show', compact('pengiriman', 'settings'));
    }

    /**
     * FASE 4 CLOSED-LOOP FEEDBACK:
     * Konfirmasi penerimaan bantuan di posko -> stok beras bertambah -> C3 (Ketahanan Stok)
     * otomatis dihitung ulang -> prioritas ARAS menyesuaikan ke titik kritis berikutnya!
     */
    public function konfirmasiTerima(Request $request, PengirimanLogistik $pengiriman): RedirectResponse
    {
        if ($pengiriman->status !== PengirimanLogistik::STATUS_PERJALANAN) {
            return back()->with('warning', "Pengiriman {$pengiriman->nomor_spp} sudah tidak dalam status perjalanan.");
        }

        $validated = $request->validate([
            'penerima_posko' => ['nullable', 'string', 'max:120'],
        ]);

        $alt = $pengiriman->alternatif;
        $konsumsi = (float) PengaturanSpk::getValue('konsumsi_beras_per_jiwa', 0.40);
        $stokPerPosko = (float) PengaturanSpk::getValue('stok_awal_per_posko', 75);
        $c3Kriteria = Kriteria::where('kode', 'C3')->first();

        $c3Before = null;
        $c3After = null;

        DB::transaction(function () use ($pengiriman, $validated, $alt, $konsumsi, $stokPerPosko, $c3Kriteria, &$c3Before, &$c3After) {
            if ($c3Kriteria) {
                $c3Before = $alt->getNilaiUntukKriteria($c3Kriteria->id);
                $kebutuhanHarian = max(1, $alt->jumlah_pengungsi) * max(0.05, $konsumsi);
                $stokAwalKg = $alt->stok_beras_kg !== null
                    ? (float) $alt->stok_beras_kg
                    : ($c3Before !== null ? ($c3Before * $kebutuhanHarian) : ($alt->jumlah_posko * $stokPerPosko));

                $stokBaruKg = $stokAwalKg + (float) $pengiriman->volume_beras_kg;
                $c3After = round($stokBaruKg / $kebutuhanHarian, 2);

                $alt->update([
                    'stok_beras_kg' => round($stokBaruKg, 2),
                    'status_distribusi' => Alternatif::STATUS_TERSUPLAI,
                ]);

                AlternatifNilai::updateOrCreate(
                    ['alternatif_id' => $alt->id, 'kriteria_id' => $c3Kriteria->id],
                    ['nilai_mentah' => $c3After]
                );
            } else {
                $alt->update(['status_distribusi' => Alternatif::STATUS_TERSUPLAI]);
            }

            $pengiriman->update([
                'status' => PengirimanLogistik::STATUS_DITERIMA,
                'waktu_diterima' => now(),
                'penerima_posko' => trim((string) ($validated['penerima_posko'] ?? 'Koordinator Posko ' . $alt->nama)),
                'c3_sebelum' => $c3Before ?? $pengiriman->c3_sebelum,
                'c3_sesudah' => $c3After,
            ]);
        });

        $msg = "Pengiriman {$pengiriman->nomor_spp} dikonfirmasi DITERIMA di {$alt->nama} (+".number_format($pengiriman->volume_beras_kg, 0, ',', '.').' kg beras).';
        if ($c3Before !== null && $c3After !== null) {
            $msg .= ' Ketahanan Stok (C3) naik otomatis dari ' . number_format($c3Before, 2, ',', '.') . ' hari → ' . number_format($c3After, 2, ',', '.') . ' hari, dan urutan prioritas ARAS telah diperbarui!';
        }

        return redirect()
            ->route('pengiriman.index', ['operasi_id' => $pengiriman->operasi_bencana_id])
            ->with('success', $msg);
    }

    public function batalkan(PengirimanLogistik $pengiriman): RedirectResponse
    {
        if ($pengiriman->status !== PengirimanLogistik::STATUS_PERJALANAN) {
            return back()->with('warning', 'Hanya pengiriman yang sedang dalam perjalanan yang dapat dibatalkan.');
        }

        DB::transaction(function () use ($pengiriman) {
            $pengiriman->update(['status' => PengirimanLogistik::STATUS_DIBATALKAN]);

            $alt = $pengiriman->alternatif;
            $hasDelivered = $alt->pengirimans()
                ->where('status', PengirimanLogistik::STATUS_DITERIMA)
                ->exists();
            $hasOtherInTransit = $alt->pengirimans()
                ->where('id', '!=', $pengiriman->id)
                ->where('status', PengirimanLogistik::STATUS_PERJALANAN)
                ->exists();

            $newStatus = $hasOtherInTransit
                ? Alternatif::STATUS_DIKIRIM
                : ($hasDelivered ? Alternatif::STATUS_TERSUPLAI : Alternatif::STATUS_MENUNGGU);

            $alt->update(['status_distribusi' => $newStatus]);
        });

        return redirect()
            ->route('pengiriman.index', ['operasi_id' => $pengiriman->operasi_bencana_id])
            ->with('success', "Pengiriman {$pengiriman->nomor_spp} telah dibatalkan.");
    }
}
