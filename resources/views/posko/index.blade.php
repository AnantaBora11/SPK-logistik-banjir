@extends('layouts.app')

@section('title', 'Posko & Kaji Cepat TRC')
@section('page_title', 'Posko & Laporan Kaji Cepat TRC')
@section('page_subtitle', ($operasi?->kode ?? 'Operasi') . ' · ' . ($operasi?->nama ?? 'Belum ada operasi') . ' — ' . $kriterias->count() . ' kriteria aktif')

@section('content')
@php
    $scaleBadgeStyle = static function (?int $skala, string $sifat): string {
        if ($skala === null) {
            return 'bg-red-50 text-red-700';
        }
        $urgency = $sifat === 'benefit' ? $skala : (6 - $skala);

        return match ($urgency) {
            5 => 'bg-red-600 text-white',
            4 => 'bg-orange-100 text-orange-900',
            3 => 'bg-amber-100 text-amber-900',
            2 => 'bg-lime-100 text-lime-900',
            default => 'bg-emerald-50 text-emerald-800',
        };
    };

    $distStatusStyle = [
        \App\Models\Alternatif::STATUS_MENUNGGU => ['dot' => 'bg-zinc-400', 'text' => 'text-zinc-500'],
        \App\Models\Alternatif::STATUS_DIKIRIM => ['dot' => 'bg-amber-500', 'text' => 'text-amber-700'],
        \App\Models\Alternatif::STATUS_TERSUPLAI => ['dot' => 'bg-emerald-600', 'text' => 'text-emerald-700'],
    ];
@endphp

{{-- Missing Criteria Values Alert --}}
<div data-async-region="posko-missing">
@if (! empty($missingByKriteria))
    <div class="mb-5 rounded-xl bg-amber-50/90 p-4 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="font-bold text-amber-950">Ada kriteria aktif yang belum terisi pada sebagian lokasi</div>
                <p class="mt-0.5 text-zinc-700">Lengkapi nilai yang kosong agar seluruh lokasi masuk dalam perhitungan prioritas ARAS:</p>
            </div>
            <div class="flex flex-wrap gap-1.5">
                @foreach ($missingByKriteria as $m)
                    <a href="{{ route('posko.bulk-fill', ['kriterium' => $m['kriteria']->id, 'operasi_id' => $operasi?->id]) }}"
                       class="rounded-lg bg-zinc-900 px-3 py-1.5 font-mono text-[11px] font-semibold text-white hover:bg-zinc-800">
                        Isi Massal {{ $m['kriteria']->kode }} ({{ $m['count'] }}) →
                    </a>
                @endforeach
            </div>
        </div>
    </div>
@endif
</div>

{{-- Single Unified Toolbar: Live Search + Filters on Left, Single Primary CTA + Overflow on Right --}}
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div data-async-region="posko-filters">
        <form action="{{ route('posko.index') }}" method="GET"
              data-async-form
              data-async-targets="posko-missing,posko-totals,posko-table,posko-reset-wrap"
              class="flex flex-wrap items-center gap-2">
            @if ($operasi)
                <input type="hidden" name="operasi_id" value="{{ $operasi->id }}">
            @endif
            <input type="search" name="q" value="{{ $search }}" data-async-search
                   placeholder="Cari kode, kelurahan, kecamatan..."
                   autocomplete="off"
                   class="w-56 rounded-lg border border-zinc-200 bg-white px-3 py-2 text-xs focus:border-zinc-900 focus:outline-none">
            @if ($kotaOptions->count() > 1)
                <select name="kota" data-async-change class="rounded-lg border border-zinc-200 bg-white px-2.5 py-2 text-xs text-zinc-700 focus:border-zinc-900 focus:outline-none">
                    <option value="">Semua Wilayah</option>
                    @foreach ($kotaOptions as $kota)
                        <option value="{{ $kota }}" @selected($kotaFilter === $kota)>{{ $kota }}</option>
                    @endforeach
                </select>
            @endif
            <select name="status_distribusi" data-async-change class="rounded-lg border border-zinc-200 bg-white px-2.5 py-2 text-xs text-zinc-700 focus:border-zinc-900 focus:outline-none">
                <option value="">Semua Status</option>
                @foreach (\App\Models\Alternatif::statusDistribusiOptions() as $stVal => $stLbl)
                    <option value="{{ $stVal }}" @selected($statusFilter === $stVal)>{{ $stLbl }}</option>
                @endforeach
            </select>
            <span data-async-region="posko-reset-wrap">
                @if ($search !== '' || $kotaFilter !== '' || $statusFilter !== '')
                    <a href="{{ route('posko.index', $operasi ? ['operasi_id' => $operasi->id] : []) }}"
                       data-async-link data-async-targets="posko-missing,posko-filters,posko-totals,posko-table"
                       class="inline-flex items-center rounded-lg px-2 py-1.5 text-xs font-semibold text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900">
                        Reset
                    </a>
                @endif
            </span>
        </form>
    </div>

    <div data-async-region="posko-actions" class="flex flex-wrap items-center gap-2">
        <button type="button" onclick="document.getElementById('csv-import-drawer')?.classList.toggle('hidden')"
                class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-50">
            Import CSV
        </button>

        <a href="{{ route('posko.create', $operasi ? ['operasi_id' => $operasi->id] : []) }}"
           class="inline-flex items-center gap-1.5 rounded-lg bg-[#c2410c] px-4 py-2 text-xs font-semibold text-white hover:bg-[#9a3412]">
            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
            <span>Catat Posko</span>
        </a>

        {{-- Secondary Utilities Overflow --}}
        <div class="relative" data-dropdown>
            <button type="button" data-dropdown-trigger aria-label="Opsi lainnya"
                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-zinc-200 bg-white text-zinc-500 hover:bg-zinc-100 hover:text-zinc-950">
                <i data-lucide="more-horizontal" class="h-4 w-4"></i>
            </button>
            <div data-dropdown-menu
                 class="hidden absolute right-0 z-30 mt-1.5 w-52 overflow-hidden rounded-xl border border-zinc-200 bg-white p-1 shadow-xl shadow-zinc-950/10">
                <a href="{{ route('aras.index', $operasi ? ['operasi_id' => $operasi->id] : []) }}"
                   class="flex items-center justify-between rounded-lg px-3 py-2 text-xs font-semibold text-zinc-800 hover:bg-zinc-50">
                    <span>Lihat Prioritas ARAS</span>
                    <span class="text-zinc-400">→</span>
                </a>
                <div class="my-1 border-t border-zinc-100"></div>
                <div class="px-3 py-1 font-mono text-[9px] font-bold tracking-wider text-zinc-400 uppercase">Edit Massal per Kriteria</div>
                @foreach ($kriterias as $k)
                    <a href="{{ route('posko.bulk-fill', ['kriterium' => $k->id, 'operasi_id' => $operasi?->id]) }}"
                       class="block rounded-lg px-3 py-1.5 text-xs text-zinc-700 hover:bg-zinc-50 hover:text-zinc-950">
                        <strong class="font-mono">{{ $k->kode }}</strong> · {{ \Illuminate\Support\Str::limit($k->nama, 20) }}
                    </a>
                @endforeach
                @if ($operasi && $operasi->kode === 'OPS-2026-01')
                    <div class="my-1 border-t border-zinc-100"></div>
                    <form action="{{ route('posko.reset-dataset') }}" method="POST"
                          onsubmit="return confirm('Pulihkan data kaji cepat OPS-2026-01 ke kondisi awal BPBD DKI Jakarta (34 kelurahan)?')">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-semibold text-red-600 hover:bg-red-50">
                            <i data-lucide="rotate-ccw" class="h-3.5 w-3.5"></i>
                            <span>Pulihkan Data Awal DKI</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Collapsible CSV Import Panel --}}
@if ($operasis->isNotEmpty())
    <div id="csv-import-drawer" class="surface mb-5 hidden p-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3">
            <div>
                <div class="text-xs font-bold text-zinc-900">Impor Massal Laporan Kaji Cepat TRC (CSV)</div>
                <div class="text-[11px] text-zinc-500">Header kolom kriteria otomatis membaca kode aktif saat ini ({{ $kriterias->pluck('kode')->join(', ') }}).</div>
            </div>
            <a href="{{ route('posko.template-csv') }}" class="rounded-md border border-zinc-200 bg-zinc-50 px-3 py-1.5 font-mono text-[11px] font-semibold text-zinc-800 hover:bg-zinc-100">
                ↓ Template CSV ({{ $kriterias->count() }} Kriteria)
            </a>
        </div>
        <form action="{{ route('posko.import-csv') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 items-end gap-3 md:grid-cols-12">
            @csrf
            <input type="hidden" name="operasi_bencana_id" value="{{ $operasi?->id ?? $operasis->first()?->id }}">
            <div class="md:col-span-6">
                <label class="mb-1 block text-[11px] font-semibold text-zinc-700">Pilih File CSV (.csv) untuk {{ $operasi?->kode }}</label>
                <input type="file" name="csv_file" accept=".csv,.txt" required
                       class="w-full rounded-lg border border-zinc-300 bg-white px-2.5 py-1 text-xs file:mr-2 file:rounded file:border-0 file:bg-zinc-900 file:px-2.5 file:py-1 file:text-[11px] file:font-semibold file:text-white">
            </div>
            <label class="flex items-center gap-2 text-xs text-zinc-600 md:col-span-3">
                <input type="checkbox" name="replace_existing" value="1" class="rounded border-zinc-300">
                <span>Timpa data operasi ini</span>
            </label>
            <div class="md:col-span-3">
                <button type="submit" class="w-full rounded-lg bg-[#c2410c] px-4 py-2 text-xs font-semibold text-white hover:bg-[#9a3412]">
                    Unggah &amp; Impor
                </button>
            </div>
        </form>
    </div>
@endif

{{-- Main Dynamic Data Table --}}
<div data-async-region="posko-table" class="surface overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-100 px-5 py-3 text-xs">
        <div data-async-region="posko-totals" class="flex flex-wrap items-center gap-2.5 font-mono text-[11px] text-zinc-500 tabular-nums">
            <span><strong class="text-zinc-950">{{ $alternatifs->where('is_active', true)->count() }}</strong> lokasi aktif</span>
            <span class="text-zinc-300">·</span>
            <span><strong class="text-zinc-950">{{ number_format($totalPengungsi, 0, ',', '.') }}</strong> pengungsi</span>
            <span class="text-zinc-300">·</span>
            <span><strong class="text-zinc-950">{{ $totalPoskoAktif }}</strong> posko</span>
        </div>
        <span class="text-[11px] text-zinc-400">Angka mentah + skala 1–5 (merah = paling kritis)</span>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-zinc-100 text-xs">
            <thead class="bg-zinc-50/70 text-left font-mono text-[10px] font-semibold tracking-wider text-zinc-400 uppercase">
                <tr>
                    <th class="sticky left-0 z-10 bg-zinc-50 px-5 py-3">Lokasi</th>
                    <th class="px-3 py-3 text-right">Pengungsi</th>
                    @foreach ($kriterias as $k)
                        <th class="px-3 py-3 text-right" title="{{ $k->nama }} ({{ $k->label_sifat }})">
                            <div>{{ $k->kode }} <span class="{{ $k->sifat === 'benefit' ? 'text-emerald-700' : 'text-orange-700' }}">{{ $k->sifat === 'benefit' ? '↑' : '↓' }}</span></div>
                            <div class="font-sans text-[9px] font-normal text-zinc-400 normal-case">{{ $k->satuan }}</div>
                        </th>
                    @endforeach
                    <th class="px-3 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 bg-white">
                @forelse ($alternatifs as $alt)
                    @php
                        $stStyle = $distStatusStyle[$alt->status_distribusi] ?? ['dot' => 'bg-zinc-400', 'text' => 'text-zinc-500'];
                    @endphp
                    <tr class="{{ $alt->is_active ? 'hover:bg-zinc-50/70' : 'bg-zinc-50/50 opacity-50' }}">
                        <td class="sticky left-0 z-10 bg-white px-5 py-3">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-[11px] font-bold text-zinc-400">{{ $alt->kode }}</span>
                                <span class="font-bold text-zinc-950">{{ $alt->nama }}</span>
                                @if (! $alt->is_active)
                                    <span class="font-mono text-[10px] text-zinc-400">· Nonaktif</span>
                                @endif
                            </div>
                            <div class="mt-0.5 text-[11px] text-zinc-400">
                                {{ collect([$alt->kecamatan, $alt->kota_kabupaten])->filter()->join(', ') ?: '—' }}
                                @if ($alt->tma_maks_cm)
                                    · TMA {{ $alt->tma_maks_cm }} cm
                                @endif
                            </div>
                        </td>
                        <td class="px-3 py-3 text-right font-mono tabular-nums">
                            <div class="font-semibold text-zinc-900">{{ number_format($alt->jumlah_pengungsi, 0, ',', '.') }}</div>
                            <div class="text-[10px] text-zinc-400">{{ $alt->jumlah_posko }} posko</div>
                        </td>
                        @foreach ($kriterias as $k)
                            @php $cell = $scalePreview[$alt->id][$k->id] ?? null; @endphp
                            <td class="px-3 py-3 text-right font-mono tabular-nums">
                                @if ($cell !== null)
                                    <div class="inline-flex items-center gap-1.5">
                                        <span class="font-semibold text-zinc-800">
                                            {{ rtrim(rtrim(number_format($cell['raw'], 2, ',', '.'), '0'), ',') }}
                                        </span>
                                        <span class="inline-flex h-5 min-w-6 items-center justify-center rounded px-1 text-[10px] font-bold {{ $scaleBadgeStyle($cell['skala'], $k->sifat) }}"
                                              title="{{ $cell['label'] ?? 'Di luar rentang skala!' }}">
                                            {{ $cell['skala'] !== null ? 'S' . $cell['skala'] : '?' }}
                                        </span>
                                    </div>
                                @else
                                    <a href="{{ route('posko.bulk-fill', ['kriterium' => $k->id, 'operasi_id' => $operasi?->id]) }}"
                                       class="font-semibold text-amber-700 underline decoration-amber-300 underline-offset-2 hover:text-zinc-950">
                                        Isi
                                    </a>
                                @endif
                            </td>
                        @endforeach
                        <td class="px-3 py-3">
                            <span class="inline-flex items-center gap-1.5 font-mono text-[10px] font-bold {{ $stStyle['text'] }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $stStyle['dot'] }}"></span>
                                {{ $alt->status_distribusi_label }}
                            </span>
                            @if ($alt->stok_beras_kg !== null)
                                <div class="font-mono text-[10px] text-zinc-400 tabular-nums">{{ number_format((float) $alt->stok_beras_kg, 0, ',', '.') }} kg beras</div>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-right">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('posko.edit', $alt) }}" class="text-xs font-semibold text-zinc-700 hover:text-[#c2410c]">Edit</a>
                                <div class="relative" data-dropdown>
                                    <button type="button" data-dropdown-trigger aria-label="Opsi {{ $alt->kode }}"
                                            class="flex h-7 w-7 items-center justify-center rounded-md text-zinc-400 hover:bg-zinc-100 hover:text-zinc-900">
                                        <i data-lucide="more-horizontal" class="h-4 w-4"></i>
                                    </button>
                                    <div data-dropdown-menu
                                         class="hidden absolute right-0 z-30 mt-1 w-44 overflow-hidden rounded-xl border border-zinc-200 bg-white p-1 text-left shadow-xl shadow-zinc-950/10">
                                        @if ($operasi)
                                            <a href="{{ route('pengiriman.create', ['operasi_id' => $operasi->id, 'alternatif_id' => $alt->id]) }}"
                                               class="block rounded-lg px-3 py-1.5 text-xs font-semibold text-zinc-800 hover:bg-zinc-50">
                                                Kirim Logistik →
                                            </a>
                                        @endif
                                        <form action="{{ route('posko.toggle', $alt) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="w-full rounded-lg px-3 py-1.5 text-left text-xs text-zinc-700 hover:bg-zinc-50">
                                                {{ $alt->is_active ? 'Nonaktifkan dari ARAS' : 'Aktifkan di ARAS' }}
                                            </button>
                                        </form>
                                        <div class="my-1 border-t border-zinc-100"></div>
                                        <form action="{{ route('posko.destroy', $alt) }}" method="POST"
                                              onsubmit="return confirm('Hapus {{ $alt->kode }} ({{ $alt->nama }})?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="w-full rounded-lg px-3 py-1.5 text-left text-xs font-semibold text-red-600 hover:bg-red-50">
                                                Hapus Posko
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $kriterias->count() + 4 }}" class="px-6 py-12 text-center">
                            <div class="text-xs font-bold text-zinc-800">Belum ada laporan posko yang cocok</div>
                            <p class="mt-1 text-xs text-zinc-400">Ubah filter pencarian atau klik <strong>Catat Posko</strong> untuk menambahkan laporan baru.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
