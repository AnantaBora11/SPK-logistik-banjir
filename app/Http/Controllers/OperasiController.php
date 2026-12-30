<?php

namespace App\Http\Controllers;

use App\Models\OperasiBencana;
use App\Models\PengirimanLogistik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OperasiController extends Controller
{
    public function index(Request $request): View
    {
        $allOperasis = OperasiBencana::terbaru()
            ->withCount([
                'alternatifs',
                'pengirimans as pengiriman_aktif_count' => fn ($q) => $q->where('status', PengirimanLogistik::STATUS_PERJALANAN),
                'pengirimans as pengiriman_selesai_count' => fn ($q) => $q->where('status', PengirimanLogistik::STATUS_DITERIMA),
            ])
            ->withSum('alternatifs', 'jumlah_pengungsi')
            ->get();

        $counts = [
            'berjalan' => $allOperasis->whereIn('status', [OperasiBencana::STATUS_AKTIF, OperasiBencana::STATUS_SIAGA])->count(),
            'arsip' => $allOperasis->where('status', OperasiBencana::STATUS_SELESAI)->count(),
            'semua' => $allOperasis->count(),
        ];

        $tab = (string) $request->input('tab', '');
        if (! in_array($tab, ['berjalan', 'arsip', 'semua'], true)) {
            $tab = $counts['berjalan'] > 0 ? 'berjalan' : 'semua';
        }

        $operasis = match ($tab) {
            'berjalan' => $allOperasis->whereIn('status', [OperasiBencana::STATUS_AKTIF, OperasiBencana::STATUS_SIAGA])->values(),
            'arsip' => $allOperasis->where('status', OperasiBencana::STATUS_SELESAI)->values(),
            default => $allOperasis,
        };

        $activeOperasi = OperasiBencana::resolveActive();
        $totalOperasis = $allOperasis->count();

        return view('operasi.index', compact('operasis', 'activeOperasi', 'tab', 'counts', 'totalOperasis'));
    }

    public function create(): View
    {
        $nextNum = OperasiBencana::count() + 1;
        $suggestedKode = 'OPS-' . now()->format('Y') . '-' . str_pad((string) $nextNum, 2, '0', STR_PAD_LEFT);
        while (OperasiBencana::where('kode', $suggestedKode)->exists()) {
            $nextNum++;
            $suggestedKode = 'OPS-' . now()->format('Y') . '-' . str_pad((string) $nextNum, 2, '0', STR_PAD_LEFT);
        }

        return view('operasi.form', [
            'operasi' => new OperasiBencana([
                'kode' => $suggestedKode,
                'jenis_bencana' => 'Banjir',
                'wilayah' => 'Provinsi DKI Jakarta',
                'tanggal_mulai' => now()->toDateString(),
                'status' => OperasiBencana::STATUS_AKTIF,
            ]),
            'statusOptions' => OperasiBencana::statusOptions(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:32', 'unique:operasi_bencanas,kode'],
            'nama' => ['required', 'string', 'max:180'],
            'jenis_bencana' => ['required', 'string', 'max:60'],
            'wilayah' => ['required', 'string', 'max:150'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['required', Rule::in(array_keys(OperasiBencana::statusOptions()))],
            'keterangan' => ['nullable', 'string', 'max:1500'],
        ]);

        $validated['kode'] = strtoupper(trim($validated['kode']));
        $operasi = OperasiBencana::create($validated);
        session(['active_operasi_id' => $operasi->id]);

        return redirect()
            ->route('posko.index', ['operasi_id' => $operasi->id])
            ->with('success', "Operasi {$operasi->kode} ({$operasi->nama}) berhasil dibuka. Silakan input atau impor data kaji cepat posko terdampak.");
    }

    public function edit(OperasiBencana $operasi): View
    {
        return view('operasi.form', [
            'operasi' => $operasi,
            'statusOptions' => OperasiBencana::statusOptions(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, OperasiBencana $operasi): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:32', Rule::unique('operasi_bencanas', 'kode')->ignore($operasi->id)],
            'nama' => ['required', 'string', 'max:180'],
            'jenis_bencana' => ['required', 'string', 'max:60'],
            'wilayah' => ['required', 'string', 'max:150'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['required', Rule::in(array_keys(OperasiBencana::statusOptions()))],
            'keterangan' => ['nullable', 'string', 'max:1500'],
        ]);

        $validated['kode'] = strtoupper(trim($validated['kode']));
        $operasi->update($validated);

        return redirect()
            ->route('operasi.index')
            ->with('success', "Operasi {$operasi->kode} berhasil diperbarui.");
    }

    public function switchActive(Request $request, OperasiBencana $operasi): RedirectResponse
    {
        session(['active_operasi_id' => $operasi->id]);

        $redirectTo = (string) $request->input('redirect_to', '');
        if ($redirectTo !== '' && str_starts_with($redirectTo, '/') && ! str_starts_with($redirectTo, '//')) {
            return redirect($redirectTo)
                ->with('success', "Operasi aktif dialihkan ke {$operasi->kode} — {$operasi->nama}.");
        }

        return redirect()
            ->route('dashboard')
            ->with('success', "Operasi aktif dialihkan ke {$operasi->kode} — {$operasi->nama}.");
    }

    public function close(OperasiBencana $operasi): RedirectResponse
    {
        $operasi->update([
            'status' => OperasiBencana::STATUS_SELESAI,
            'tanggal_selesai' => $operasi->tanggal_selesai ?? now()->toDateString(),
        ]);

        // Jika operasi yang baru diarsipkan sedang aktif dipantau, alihkan fokus ke operasi berjalan lain bila ada
        if (session('active_operasi_id') === $operasi->id) {
            $nextActive = OperasiBencana::where('id', '!=', $operasi->id)
                ->whereIn('status', [OperasiBencana::STATUS_AKTIF, OperasiBencana::STATUS_SIAGA])
                ->terbaru()
                ->first();
            if ($nextActive) {
                session(['active_operasi_id' => $nextActive->id]);
            }
        }

        return redirect()
            ->route('operasi.index')
            ->with('success', "Operasi {$operasi->kode} telah ditutup dan dipindahkan ke Arsip.");
    }

    public function reopen(OperasiBencana $operasi): RedirectResponse
    {
        $operasi->update([
            'status' => OperasiBencana::STATUS_AKTIF,
            'tanggal_selesai' => null,
        ]);

        session(['active_operasi_id' => $operasi->id]);

        return redirect()
            ->route('operasi.index', ['tab' => 'berjalan'])
            ->with('success', "Operasi {$operasi->kode} diaktifkan kembali dari arsip.");
    }

    public function destroy(OperasiBencana $operasi): RedirectResponse
    {
        if (OperasiBencana::count() <= 1) {
            return redirect()
                ->route('operasi.index')
                ->with('warning', 'Minimal harus ada 1 operasi bencana tersimpan di sistem.');
        }

        $label = "{$operasi->kode} ({$operasi->nama})";
        $wasActive = session('active_operasi_id') === $operasi->id;
        $operasi->delete();

        if ($wasActive) {
            session()->forget('active_operasi_id');
        }

        return redirect()
            ->route('operasi.index')
            ->with('success', "Operasi {$label} beserta data posko dan pengirimannya berhasil dihapus.");
    }
}
