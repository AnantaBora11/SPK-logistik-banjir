@extends('layouts.app')

@section('title', 'Prioritas Distribusi Logistik')
@section('page_title', 'Prioritas Distribusi Logistik')
@section('page_subtitle', ($operasi?->kode ?? 'Operasi') . ' · ' . ($operasi?->nama ?? 'Belum ada operasi') . ' · Bobot AHP (CR ' . number_format($aras['ahp']['cr'] * 100, 2, ',', '.') . '%)')

@section('content')
@php
    $kriterias = $aras['kriterias'];
    $costKriterias = $kriterias->where('sifat', 'cost')->values();
    $kloterBarBg = [
        'rose' => 'bg-red-600',
        'amber' => 'bg-amber-400',
        'emerald' => 'bg-emerald-600',
        'sky' => 'bg-sky-600',
        'indigo' => 'bg-indigo-600',
        'slate' => 'bg-zinc-500',
    ];
    $kloterDot = [
        'rose' => 'bg-red-600',
        'amber' => 'bg-amber-500',
        'emerald' => 'bg-emerald-600',
        'sky' => 'bg-sky-600',
        'indigo' => 'bg-indigo-600',
        'slate' => 'bg-zinc-500',
    ];
    $kloterFill = [
        'rose' => '#dc2626',
        'amber' => '#d97706',
        'emerald' => '#059669',
        'sky' => '#0284c7',
        'indigo' => '#4f46e5',
        'slate' => '#52525b',
    ];
@endphp

{{-- Print-Only Official BPBD Report Header --}}
<div class="mb-5 hidden border-b-2 border-zinc-900 pb-3 print:block">
    <div class="text-base font-bold text-zinc-950">LAPORAN PRIORITAS DISTRIBUSI LOGISTIK DARURAT BANJIR (AHP + ARAS)</div>
    <div class="text-xs text-zinc-700">{{ $settings['nama_instansi'] ?? 'BPBD Provinsi DKI Jakarta' }} · {{ $operasi?->kode }} — {{ $operasi?->nama }}</div>
    <div class="mt-1 font-mono text-[10px] text-zinc-500">
        Bobot: EVN Eksak AHP · CR AHP = {{ number_format($aras['ahp']['cr'] * 100, 2, ',', '.') }}% · Dicetak: {{ now()->format('d/m/Y H:i') }} WIB
    </div>
</div>

{{-- Single Unified Control Bar: Primary View Tabs on Left, Export/Print on Right --}}
<div class="mb-5 flex flex-wrap items-center justify-between gap-3 print:hidden">
    <div data-async-region="aras-tabs" class="inline-flex rounded-lg border border-zinc-200 bg-white p-0.5 text-xs font-semibold">
        <a href="{{ route('aras.index', ['operasi_id' => $operasi?->id, 'tab' => 'peringkat']) }}"
           data-async-link
           data-async-targets="aras-tabs,aras-workspace"
           class="rounded-md px-4 py-1.5 transition {{ $tab === 'peringkat' ? 'bg-zinc-900 text-white' : 'text-zinc-600 hover:text-zinc-900' }}">
            Peringkat &amp; Rekomendasi
        </a>
        <a href="{{ route('aras.index', ['operasi_id' => $operasi?->id, 'tab' => 'matriks']) }}"
           data-async-link
           data-async-targets="aras-tabs,aras-workspace"
           class="rounded-md px-4 py-1.5 transition {{ $tab === 'matriks' ? 'bg-zinc-900 text-white' : 'text-zinc-600 hover:text-zinc-900' }}">
            Rincian Perhitungan (ARAS 5 Langkah)
        </a>
    </div>

    <div data-async-region="aras-export-actions" class="flex flex-wrap items-center gap-2">
        @if ($aras['ready'] && $operasi)
            <a href="{{ route('aras.export-csv', ['operasi_id' => $operasi->id]) }}"
               class="rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-xs font-semibold text-zinc-700 hover:bg-zinc-50">
                ↓ Export CSV
            </a>
            <button type="button" onclick="window.print()"
                    class="rounded-lg bg-zinc-900 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-zinc-800">
                Cetak / PDF
            </button>
        @endif
    </div>
</div>

<div data-async-region="aras-workspace">
{{-- Incomplete Rows Notice --}}
@if (! empty($aras['incomplete_alternatifs']))
    <div class="mb-5 rounded-xl bg-amber-50/90 p-4 text-xs print:hidden">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="font-bold text-amber-950">{{ count($aras['incomplete_alternatifs']) }} lokasi dilewati karena data kriteria belum lengkap / di luar rentang skala</div>
                <p class="mt-0.5 text-zinc-700">Lengkapi nilai kriteria yang kosong agar seluruh lokasi masuk perangkingan ARAS.</p>
            </div>
            <div class="flex flex-wrap gap-1.5">
                @foreach ($aras['missing_by_kriteria'] as $m)
                    <a href="{{ route('posko.bulk-fill', ['kriterium' => $m['kriteria']->id, 'operasi_id' => $operasi?->id]) }}"
                       class="rounded-lg bg-zinc-900 px-3 py-1.5 font-mono text-[11px] font-semibold text-white hover:bg-zinc-800">
                        Isi Massal {{ $m['kriteria']->kode }} ({{ $m['count'] }}) →
                    </a>
                @endforeach
            </div>
        </div>
    </div>
@endif

@if (! $aras['ready'])
    <div class="surface p-10 text-center">
        <div class="text-sm font-bold text-zinc-900">Belum Dapat Menjalankan Perhitungan Prioritas ARAS</div>
        <p class="mx-auto mt-1 max-w-lg text-xs text-zinc-500">
            Pastikan tersedia minimal 2 kriteria aktif dan minimal 1 posko pada operasi ini yang seluruh nilai kriterianya terisi lengkap.
        </p>
        <div class="mt-4 flex justify-center gap-2">
            <a href="{{ route('posko.create', $operasi ? ['operasi_id' => $operasi->id] : []) }}" class="rounded-lg bg-[#c2410c] px-4 py-2 text-xs font-semibold text-white hover:bg-[#9a3412]">+ Catat Posko</a>
            <a href="{{ route('posko.index', $operasi ? ['operasi_id' => $operasi->id] : []) }}" class="rounded-lg border border-zinc-200 bg-white px-4 py-2 text-xs font-semibold text-zinc-700">Kelola Posko</a>
        </div>
    </div>
@else
    @if ($tab === 'peringkat')
        {{-- 1. EXECUTIVE SUMMARY: KLOTER PROPORTION + TOP 3 ACTION CARDS --}}
        <section class="surface mb-6 p-5">
            <div class="flex flex-wrap items-baseline justify-between gap-2 text-xs text-zinc-500">
                <div class="flex flex-wrap items-baseline gap-x-4 gap-y-1">
                    <span><strong class="font-mono text-zinc-950">{{ count($aras['rankings']) }}</strong> lokasi dievaluasi</span>
                    <span><strong class="font-mono text-zinc-950">{{ number_format($aras['total_pengungsi'], 0, ',', '.') }}</strong> pengungsi</span>
                    <span>Rata-rata Ki <strong class="font-mono text-zinc-950">{{ number_format($aras['avg_ki_percent'], 2, ',', '.') }}%</strong></span>
                </div>
                <span class="font-mono text-[11px] text-zinc-400">
                    {{ $kriterias->map(fn ($k) => $k->kode . ' ' . number_format($aras['weights'][$k->id] * 100, 1, ',', '.') . '%')->join(' · ') }}
                </span>
            </div>

            <div class="mt-3 flex h-2.5 w-full overflow-hidden rounded-full bg-zinc-100">
                @foreach ($aras['kloter_summary'] as $ks)
                    @if ($ks['count'] > 0)
                        <div class="h-full {{ $kloterBarBg[$ks['kloter']->warna] ?? 'bg-zinc-500' }}"
                             style="width: {{ max(4, $ks['percent_lokasi']) }}%"
                             title="{{ $ks['kloter']->nama }}: {{ $ks['count'] }} lokasi"></div>
                    @endif
                @endforeach
            </div>

            <div class="mt-2.5 flex flex-wrap items-center gap-x-6 gap-y-1 text-xs">
                @foreach ($aras['kloter_summary'] as $ks)
                    <div class="inline-flex items-center gap-1.5">
                        <span class="h-2 w-2 rounded-full {{ $kloterDot[$ks['kloter']->warna] ?? 'bg-zinc-500' }}"></span>
                        <strong class="font-mono text-zinc-950">{{ $ks['kloter']->kode }}:</strong>
                        <span class="font-semibold text-zinc-800">{{ $ks['count'] }} lokasi</span>
                        <span class="font-mono text-[11px] text-zinc-400">({{ number_format($ks['pengungsi'], 0, ',', '.') }} jiwa)</span>
                    </div>
                @endforeach
            </div>

            {{-- Top 3 Priority Dispatch Cards --}}
            @php $topThree = array_slice($aras['rankings'], 0, 3); @endphp
            <div class="mt-5 grid grid-cols-1 gap-3 md:grid-cols-3">
                @foreach ($topThree as $item)
                    @php
                        $alt = $item['alternatif'];
                        $kl = $item['kloter'];
                        $barHex = $kloterFill[$kl?->warna ?? 'slate'] ?? '#52525b';
                    @endphp
                    <div class="flex flex-col justify-between rounded-xl border border-zinc-200/90 bg-zinc-50/50 p-4">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-mono text-xs font-bold text-[#c2410c]">#{{ $item['rank'] }}</span>
                                        <span class="truncate text-sm font-bold text-zinc-950">{{ $alt->nama }}</span>
                                    </div>
                                    <div class="mt-0.5 text-[11px] text-zinc-500">
                                        <span class="font-mono">{{ $alt->kode }}</span> · {{ collect([$alt->kecamatan, $alt->kota_kabupaten])->filter()->join(', ') ?: '—' }}
                                    </div>
                                </div>
                                <div class="shrink-0 text-right font-mono">
                                    <div class="text-base font-bold text-zinc-950 tabular-nums">{{ number_format($item['score_percent'], 2, ',', '.') }}%</div>
                                    <div class="text-[10px] font-bold" style="color: {{ $barHex }}">{{ $kl?->kode ?? '-' }}</div>
                                </div>
                            </div>

                            <div class="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-zinc-200">
                                <div class="h-full rounded-full" style="width: {{ min(100, $item['score_percent']) }}%; background-color: {{ $barHex }}"></div>
                            </div>

                            <div class="mt-2.5 flex flex-wrap gap-x-3 gap-y-1 font-mono text-[10px] text-zinc-500 tabular-nums">
                                <span><strong class="text-zinc-800">{{ number_format($alt->jumlah_pengungsi, 0, ',', '.') }}</strong> jiwa</span>
                                @foreach ($kriterias->take(4) as $k)
                                    <span>{{ $k->kode }} <strong class="text-zinc-800">{{ rtrim(rtrim(number_format($item['raw'][$k->id], 2, ',', '.'), '0'), ',') }}</strong></span>
                                @endforeach
                            </div>
                        </div>

                        <div class="mt-3.5 flex items-center justify-between border-t border-zinc-200/70 pt-2.5 print:hidden">
                            @if ($alt->status_distribusi === \App\Models\Alternatif::STATUS_DIKIRIM && $item['active_shipment'])
                                <a href="{{ route('pengiriman.show', $item['active_shipment']) }}"
                                   class="inline-flex items-center gap-1.5 font-mono text-[11px] font-bold text-amber-700 hover:underline">
                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                    <span>Di Jalan ({{ $item['active_shipment']->nomor_spp }}) →</span>
                                </a>
                            @else
                                <span class="inline-flex items-center gap-1.5 font-mono text-[10px] font-semibold {{ $alt->status_distribusi === \App\Models\Alternatif::STATUS_TERSUPLAI ? 'text-emerald-700' : 'text-zinc-500' }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $alt->status_distribusi === \App\Models\Alternatif::STATUS_TERSUPLAI ? 'bg-emerald-600' : 'bg-zinc-400' }}"></span>
                                    {{ $alt->status_distribusi_label }}
                                    @if ($item['delivered_kg'] > 0)
                                        ({{ number_format($item['delivered_kg'], 0, ',', '.') }} kg)
                                    @endif
                                </span>
                                @if ($operasi)
                                    <a href="{{ route('pengiriman.create', ['operasi_id' => $operasi->id, 'alternatif_id' => $alt->id]) }}"
                                       class="rounded-md bg-zinc-900 px-3 py-1 text-[11px] font-semibold text-white hover:bg-[#c2410c]">
                                        Kirim →
                                    </a>
                                @endif
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- 2. PRIMARY FOCUS: FULL AUTO-SORTED RANKING TABLE (Above secondary charts for immediate action!) --}}
        <section class="surface mb-6 overflow-hidden" data-aras-filter-root>
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 px-5 py-3.5">
                <div>
                    <h2 class="text-sm font-bold text-zinc-950">Daftar Urut Prioritas Distribusi</h2>
                    <span class="font-mono text-[11px] text-zinc-400">
                        <strong class="text-zinc-700" data-aras-visible-count>{{ count($aras['rankings']) }}</strong>/{{ count($aras['rankings']) }} lokasi · pemecah seri: {{ $aras['primary_kriteria']?->kode ?? 'C1' }} → Pengungsi
                    </span>
                </div>

                {{-- Instant 0ms Live Search & Kloter Filter --}}
                <div class="flex flex-wrap items-center gap-2 print:hidden">
                    <input type="search" data-aras-table-search placeholder="Cari kelurahan, kode, wilayah..." autocomplete="off"
                           class="w-52 rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-xs focus:border-zinc-900 focus:outline-none">
                    <div class="inline-flex rounded-lg border border-zinc-200 bg-zinc-50 p-0.5 font-mono text-[11px] font-semibold">
                        <button type="button" data-aras-kloter-btn="" class="rounded-md bg-zinc-900 px-2.5 py-1 text-white">Semua</button>
                        @foreach ($aras['kloter_summary'] as $ks)
                            <button type="button" data-aras-kloter-btn="{{ $ks['kloter']->kode }}"
                                    class="rounded-md px-2.5 py-1 text-zinc-600 hover:bg-white hover:text-zinc-950">
                                {{ $ks['kloter']->kode }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-100 text-xs">
                    <thead class="bg-zinc-50/70 text-left font-mono text-[10px] font-semibold tracking-wider text-zinc-400 uppercase">
                        <tr>
                            <th class="px-4 py-3 text-center">Rank</th>
                            <th class="px-3.5 py-3">Lokasi</th>
                            <th class="px-3 py-3 text-right">Pengungsi</th>
                            @foreach ($kriterias as $k)
                                <th class="px-2.5 py-3 text-right" title="{{ $k->nama }}">{{ $k->kode }}</th>
                            @endforeach
                            <th class="min-w-36 px-3.5 py-3">Skor Ki (%)</th>
                            <th class="px-3.5 py-3">Kloter &amp; Instruksi</th>
                            <th class="px-4 py-3 text-right print:hidden">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 bg-white">
                        @foreach ($aras['rankings'] as $row)
                            @php
                                $alt = $row['alternatif'];
                                $kl = $row['kloter'];
                                $fillHex = $kloterFill[$kl?->warna ?? 'slate'] ?? '#52525b';
                            @endphp
                            <tr class="hover:bg-zinc-50/70"
                                data-aras-row
                                data-search-text="{{ strtolower($alt->kode . ' ' . $alt->nama . ' ' . ($alt->kecamatan ?? '') . ' ' . ($alt->kota_kabupaten ?? '')) }}"
                                data-kloter-code="{{ $kl?->kode ?? '' }}">
                                <td class="px-4 py-3 text-center font-mono">
                                    <span class="inline-flex h-6 min-w-7 items-center justify-center rounded-md px-1.5 text-xs font-bold tabular-nums {{ $row['rank'] <= 3 ? 'bg-zinc-900 text-white' : 'text-zinc-500' }}">
                                        #{{ $row['rank'] }}
                                    </span>
                                </td>
                                <td class="px-3.5 py-3">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-bold text-zinc-950">{{ $alt->nama }}</span>
                                        <span class="font-mono text-[10px] text-zinc-400">{{ $alt->kode }}</span>
                                        @if ($row['is_tied'])
                                            <span class="font-mono text-[9px] text-zinc-400" title="Skor Ki identik — urutan diputuskan oleh {{ $row['primary_kode'] }}">
                                                · Seri ({{ $row['primary_kode'] }})
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-zinc-400">
                                        {{ collect([$alt->kecamatan, $alt->kota_kabupaten])->filter()->join(', ') ?: '—' }}
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-right font-mono font-semibold text-zinc-800 tabular-nums">
                                    {{ number_format($alt->jumlah_pengungsi, 0, ',', '.') }}
                                </td>
                                @foreach ($kriterias as $k)
                                    <td class="px-2.5 py-3 text-right font-mono tabular-nums">
                                        <div class="font-semibold text-zinc-800">{{ rtrim(rtrim(number_format($row['raw'][$k->id], 2, ',', '.'), '0'), ',') }}</div>
                                        <div class="text-[10px] text-zinc-400">S{{ $row['scales'][$k->id] }}</div>
                                    </td>
                                @endforeach
                                <td class="px-3.5 py-3">
                                    <div class="flex items-baseline justify-between font-mono tabular-nums">
                                        <span class="text-xs font-bold text-zinc-950">{{ number_format($row['score_percent'], 2, ',', '.') }}%</span>
                                        <span class="text-[10px] text-zinc-400">{{ number_format($row['s_i'], 4, ',', '.') }}</span>
                                    </div>
                                    <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-zinc-100">
                                        <div class="h-full rounded-full" style="width: {{ min(100, $row['score_percent']) }}%; background-color: {{ $fillHex }}"></div>
                                    </div>
                                </td>
                                <td class="px-3.5 py-3">
                                    <div class="flex items-center gap-1.5">
                                        <span class="h-2 w-2 shrink-0 rounded-full {{ $kloterDot[$kl?->warna ?? 'slate'] ?? 'bg-zinc-500' }}"></span>
                                        <span class="font-mono text-[11px] font-bold text-zinc-900">{{ $kl?->kode ?? '-' }}</span>
                                    </div>
                                    <div class="mt-0.5 text-[11px] text-zinc-500">{{ $row['rekomendasi'] }}</div>
                                </td>
                                <td class="px-4 py-3 text-right print:hidden">
                                    @if ($alt->status_distribusi === \App\Models\Alternatif::STATUS_DIKIRIM && $row['active_shipment'])
                                        <a href="{{ route('pengiriman.show', $row['active_shipment']) }}"
                                           class="inline-flex items-center gap-1.5 font-mono text-[11px] font-bold text-amber-700 hover:underline">
                                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                            <span>Di Jalan</span>
                                        </a>
                                    @else
                                        <div class="flex flex-col items-end gap-1">
                                            @if ($operasi)
                                                <a href="{{ route('pengiriman.create', ['operasi_id' => $operasi->id, 'alternatif_id' => $alt->id]) }}"
                                                   class="rounded-md bg-zinc-900 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-[#c2410c]">
                                                    Kirim →
                                                </a>
                                            @endif
                                            @if ($alt->status_distribusi === \App\Models\Alternatif::STATUS_TERSUPLAI)
                                                <span class="inline-flex items-center gap-1 font-mono text-[10px] font-semibold text-emerald-700">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                                                    Tersuplai
                                                    @if ($row['delivered_kg'] > 0)
                                                        · {{ number_format($row['delivered_kg'], 0, ',', '.') }} kg
                                                    @endif
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        <tr data-aras-empty-row class="hidden">
                            <td colspan="{{ $kriterias->count() + 6 }}" class="px-6 py-8 text-center text-xs text-zinc-400">
                                Tidak ada lokasi yang cocok dengan kata kunci atau filter kloter tersebut.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 3. SUPPORTING ANALYTICS CHARTS --}}
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12 print:hidden">
            <div class="surface p-5 xl:col-span-7">
                <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-zinc-950">Grafik Skor Prioritas ({{ count($topChart['labels']) }} Teratas)</h3>
                        <p class="text-xs text-zinc-500">Merah = Kloter 1, Kuning = Kloter 2, Hijau = Kloter 3.</p>
                    </div>
                    <span class="font-mono text-[11px] text-zinc-400">Skala Ki 0–100%</span>
                </div>
                <div class="w-full" style="height: {{ max(240, count($topChart['labels']) * 26) }}px;">
                    <canvas id="arasTopChart" data-chart-payload='@json($topChart)'></canvas>
                </div>
            </div>

            <div class="surface p-5 xl:col-span-5">
                <div class="mb-3">
                    <h3 class="text-sm font-bold text-zinc-950">Beban Pengungsi per Kloter &amp; Wilayah</h3>
                    <p class="text-xs text-zinc-500">Pemetaan kebutuhan armada tiap gelombang &amp; wilayah.</p>
                </div>

                <div class="h-44 w-full">
                    <canvas id="arasKloterChart" data-chart-payload='@json($kloterChart)'></canvas>
                </div>

                <div class="mt-4 border-t border-zinc-100 pt-3">
                    <div class="mb-2 font-mono text-[10px] font-semibold tracking-wider text-zinc-400 uppercase">Rekap Wilayah</div>
                    <div class="divide-y divide-zinc-100 text-xs">
                        @foreach ($wilayahSummary as $w)
                            <div class="flex items-center justify-between py-1.5">
                                <div>
                                    <span class="font-semibold text-zinc-900">{{ $w['kota'] }}</span>
                                    <span class="ml-1.5 font-mono text-[10px] text-zinc-400">{{ $w['lokasi'] }} lok · top #{{ $w['top_rank'] }}</span>
                                </div>
                                <div class="text-right font-mono tabular-nums">
                                    <strong class="text-zinc-900">{{ number_format($w['pengungsi'], 0, ',', '.') }}</strong>
                                    <span class="text-[10px] text-zinc-400">jiwa</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @else
        {{-- TAB 2: TRANSPARENT 5-STEP ARAS MATRIX AUDIT --}}
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 text-xs text-zinc-500">
            <span>Audit transparan 5 langkah metode ARAS (Acuan ideal <strong class="font-mono text-zinc-900">A0</strong> &amp; <strong class="font-mono text-zinc-900">S0 = {{ number_format($aras['s_values']['A0'], 4, ',', '.') }}</strong>)</span>
            <span class="font-mono text-[11px] text-zinc-400">
                A0 = [{{ $kriterias->map(fn ($k) => $k->kode . ':' . $aras['a0'][$k->id])->join(', ') }}]
            </span>
        </div>

        <div class="space-y-6">
            {{-- STEP 1 --}}
            <div class="surface overflow-hidden">
                <div class="border-b border-zinc-100 px-5 py-3.5">
                    <div class="font-mono text-[10px] font-bold text-[#c2410c] uppercase">Langkah 1 · Matriks Keputusan (X_ij) &amp; Alternatif Ideal (A0)</div>
                    <p class="mt-0.5 text-xs text-zinc-500">Baris <strong>A0</strong> mengambil nilai <strong>MAX</strong> untuk Benefit dan <strong>MIN</strong> untuk Cost. Jumlah kolom Σ menyertakan A0.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-zinc-100 font-mono text-xs tabular-nums">
                        <thead class="bg-zinc-50/70 text-[10px] font-semibold text-zinc-400 uppercase">
                            <tr>
                                <th class="sticky left-0 bg-zinc-50 px-4 py-2.5 text-left">Kode &amp; Lokasi</th>
                                @foreach ($kriterias as $k)
                                    <th class="px-3 py-2.5 text-right">{{ $k->kode }} ({{ $k->sifat === 'benefit' ? 'Max' : 'Min' }})</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 bg-white">
                            <tr class="bg-orange-50/70 font-bold text-[#9a3412]">
                                <td class="sticky left-0 bg-orange-50/90 px-4 py-2">A0 · Acuan Ideal / Optimum</td>
                                @foreach ($kriterias as $k)
                                    <td class="px-3 py-2 text-right">{{ $aras['a0'][$k->id] }}</td>
                                @endforeach
                            </tr>
                            @foreach ($aras['alternatifs'] as $alt)
                                <tr class="hover:bg-zinc-50">
                                    <td class="sticky left-0 bg-white px-4 py-2 font-sans text-zinc-800">
                                        <span class="font-mono font-bold text-zinc-400">{{ $alt->kode }}</span> · {{ $alt->nama }}
                                    </td>
                                    @foreach ($kriterias as $k)
                                        <td class="px-3 py-2 text-right text-zinc-800">{{ $aras['scale_matrix'][$alt->id][$k->id] }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                            <tr class="bg-zinc-100 font-bold text-zinc-950">
                                <td class="sticky left-0 bg-zinc-100 px-4 py-2.5">Jumlah Kolom Σ X_ij (i = 0..{{ $aras['alternatifs']->count() }})</td>
                                @foreach ($kriterias as $k)
                                    <td class="px-3 py-2.5 text-right">{{ $aras['col_sum_x'][$k->id] }}</td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- STEP 2 --}}
            <div class="surface overflow-hidden">
                <div class="border-b border-zinc-100 px-5 py-3.5">
                    <div class="font-mono text-[10px] font-bold text-[#c2410c] uppercase">Langkah 2 · Normalisasi Matriks (x̄_ij) — Benefit 1-Tahap &amp; Cost 2-Tahap (1/X)</div>
                    <p class="mt-0.5 text-xs text-zinc-500">Benefit: <code>X_ij / ΣX_ij</code> · Cost: <code>X*_ij = 1/X_ij</code> lalu <code>X*_ij / ΣX*_ij</code>. Valid jika tiap kolom berjumlah <strong>1,0000</strong>.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-zinc-100 font-mono text-xs tabular-nums">
                        <thead class="bg-zinc-50/70 text-[10px] font-semibold text-zinc-400 uppercase">
                            <tr>
                                <th class="sticky left-0 bg-zinc-50 px-4 py-2.5 text-left">Kode &amp; Lokasi</th>
                                @foreach ($costKriterias as $ck)
                                    <th class="bg-amber-50/60 px-3 py-2.5 text-right text-amber-900">1/{{ $ck->kode }} (2a)</th>
                                @endforeach
                                @foreach ($kriterias as $k)
                                    <th class="px-3 py-2.5 text-right">x̄_{{ $k->kode }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 bg-white">
                            <tr class="bg-orange-50/70 font-bold text-[#9a3412]">
                                <td class="sticky left-0 bg-orange-50/90 px-4 py-2">A0 · Acuan Ideal / Optimum</td>
                                @foreach ($costKriterias as $ck)
                                    <td class="bg-amber-50/50 px-3 py-2 text-right">{{ number_format($aras['inverse_cost']['A0'][$ck->id], 4, ',', '.') }}</td>
                                @endforeach
                                @foreach ($kriterias as $k)
                                    <td class="px-3 py-2 text-right">{{ number_format($aras['normalized']['A0'][$k->id], 4, ',', '.') }}</td>
                                @endforeach
                            </tr>
                            @foreach ($aras['alternatifs'] as $alt)
                                <tr class="hover:bg-zinc-50">
                                    <td class="sticky left-0 bg-white px-4 py-2 font-sans text-zinc-800">
                                        <span class="font-mono font-bold text-zinc-400">{{ $alt->kode }}</span> · {{ $alt->nama }}
                                    </td>
                                    @foreach ($costKriterias as $ck)
                                        <td class="bg-amber-50/25 px-3 py-2 text-right text-zinc-600">{{ number_format($aras['inverse_cost'][$alt->id][$ck->id], 4, ',', '.') }}</td>
                                    @endforeach
                                    @foreach ($kriterias as $k)
                                        <td class="px-3 py-2 text-right text-zinc-800">{{ number_format($aras['normalized'][$alt->id][$k->id], 4, ',', '.') }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                            <tr class="bg-emerald-50 font-bold text-emerald-900">
                                <td class="sticky left-0 bg-emerald-50 px-4 py-2.5">Jumlah Kolom (Valid = 1,0000)</td>
                                @foreach ($costKriterias as $ck)
                                    <td class="px-3 py-2.5 text-right">{{ number_format($aras['col_sum_inv'][$ck->id], 4, ',', '.') }}</td>
                                @endforeach
                                @foreach ($kriterias as $k)
                                    <td class="px-3 py-2.5 text-right">{{ number_format($aras['col_sum_norm'][$k->id], 4, ',', '.') }}</td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- STEPS 3, 4 & 5 --}}
            <div class="surface overflow-hidden">
                <div class="border-b border-zinc-100 px-5 py-3.5">
                    <div class="font-mono text-[10px] font-bold text-[#c2410c] uppercase">Langkah 3, 4 &amp; 5 · Matriks Terbobot (D_ij), Fungsi Optimum (S_i), &amp; Utilitas (K_i = S_i / S_0)</div>
                    <p class="mt-0.5 text-xs text-zinc-500">
                        Bobot EVN Eksak AHP: {{ $kriterias->map(fn ($k) => $k->kode . ' = ' . number_format($aras['weights'][$k->id], 4, ',', '.'))->join(' · ') }}.
                    </p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-zinc-100 font-mono text-xs tabular-nums">
                        <thead class="bg-zinc-50/70 text-[10px] font-semibold text-zinc-400 uppercase">
                            <tr>
                                <th class="sticky left-0 bg-zinc-50 px-4 py-2.5 text-left">Kode &amp; Lokasi</th>
                                @foreach ($kriterias as $k)
                                    <th class="px-3 py-2.5 text-right">D_{{ $k->kode }}</th>
                                @endforeach
                                <th class="bg-zinc-100 px-3 py-2.5 text-right text-zinc-900">S_i = ΣD</th>
                                <th class="bg-emerald-50 px-3 py-2.5 text-right text-emerald-900">K_i = S_i/S_0</th>
                                <th class="bg-emerald-50 px-3 py-2.5 text-right text-emerald-900">Skor (%)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 bg-white">
                            <tr class="bg-orange-50/70 font-bold text-[#9a3412]">
                                <td class="sticky left-0 bg-orange-50/90 px-4 py-2">A0 · Acuan Ideal / Optimum</td>
                                @foreach ($kriterias as $k)
                                    <td class="px-3 py-2 text-right">{{ number_format($aras['weighted']['A0'][$k->id], 6, ',', '.') }}</td>
                                @endforeach
                                <td class="bg-orange-100/70 px-3 py-2 text-right">{{ number_format($aras['s_values']['A0'], 6, ',', '.') }}</td>
                                <td class="bg-orange-100/70 px-3 py-2 text-right">1,0000</td>
                                <td class="bg-orange-100/70 px-3 py-2 text-right">100,00%</td>
                            </tr>
                            @foreach ($aras['alternatifs'] as $alt)
                                <tr class="hover:bg-zinc-50">
                                    <td class="sticky left-0 bg-white px-4 py-2 font-sans text-zinc-800">
                                        <span class="font-mono font-bold text-zinc-400">{{ $alt->kode }}</span> · {{ $alt->nama }}
                                    </td>
                                    @foreach ($kriterias as $k)
                                        <td class="px-3 py-2 text-right text-zinc-600">{{ number_format($aras['weighted'][$alt->id][$k->id], 6, ',', '.') }}</td>
                                    @endforeach
                                    <td class="bg-zinc-50 px-3 py-2 text-right font-semibold text-zinc-900">{{ number_format($aras['s_values'][$alt->id], 6, ',', '.') }}</td>
                                    <td class="bg-emerald-50/40 px-3 py-2 text-right font-bold text-emerald-950">{{ number_format($aras['k_values'][$alt->id], 4, ',', '.') }}</td>
                                    <td class="bg-emerald-50/40 px-3 py-2 text-right font-bold text-emerald-700">{{ number_format($aras['k_values'][$alt->id] * 100, 2, ',', '.') }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
@endif
</div>
@endsection
