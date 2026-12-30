@extends('layouts.app')

@section('title', 'Dashboard Operasi')
@section('page_title', 'Dashboard Operasi Tanggap Darurat')
@section('page_subtitle', ($operasi?->nama ?? 'Belum ada operasi aktif') . ' · ' . ($settings['nama_gudang_utama'] ?? 'Gudang Logistik BPBD'))

@section('content')
@php
    $barPalette = ['#18181b', '#c2410c', '#0369a1', '#0f766e', '#6d28d9', '#b45309', '#be123c', '#3f6212'];
    $sortedByWeight = $kriteriasAktif->sortByDesc('bobot_evn')->values();
    $klotersAktif = $kloters->where('is_active', true)->sortBy('batas_bawah')->values();
    $arasReady = ! empty($arasSnapshot['ready']);
    $topRankings = $arasReady ? array_slice($arasSnapshot['rankings'], 0, 5) : [];
    $kloter1Summary = $arasReady ? ($arasSnapshot['kloter_summary'][0] ?? null) : null;
    $failedChecks = collect($readiness['checks'])->where('ok', false)->values();
@endphp

{{-- Top Borderless Status & Operations Toolbar --}}
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
        @if ($operasi)
            <span class="inline-flex items-center gap-2 font-semibold {{ $operasi->status === 'aktif' ? 'text-red-700' : ($operasi->status === 'siaga' ? 'text-amber-700' : 'text-zinc-600') }}">
                <span class="h-2 w-2 rounded-full {{ $operasi->status === 'aktif' ? 'bg-red-600' : ($operasi->status === 'siaga' ? 'bg-amber-500' : 'bg-zinc-400') }}"></span>
                {{ $operasi->kode }} · {{ $operasi->status_label }}
            </span>
            <span class="text-zinc-300">·</span>
        @endif
        <span class="inline-flex items-center gap-1.5 font-medium {{ $readiness['ready'] ? 'text-emerald-700' : 'text-amber-700' }}">
            <span class="h-1.5 w-1.5 rounded-full {{ $readiness['ready'] ? 'bg-emerald-600' : 'bg-amber-500' }}"></span>
            SOP {{ $readiness['ready'] ? 'Siap (' . $readiness['passed'] . '/' . $readiness['total'] . ')' : 'Perlu Cek (' . $readiness['passed'] . '/' . $readiness['total'] . ')' }}
        </span>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('posko.create', $operasi ? ['operasi_id' => $operasi->id] : []) }}"
           class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-xs font-semibold text-zinc-700 hover:bg-zinc-50">
            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
            <span>Catat Kaji Cepat</span>
        </a>
        <a href="{{ route('pengiriman.create', $operasi ? ['operasi_id' => $operasi->id] : []) }}"
           class="inline-flex items-center gap-1.5 rounded-lg bg-[#c2410c] px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-[#9a3412]">
            <span>Berangkatkan Logistik →</span>
        </a>
    </div>
</div>

{{-- Actionable Warning ONLY when SOP needs attention --}}
@if ($failedChecks->isNotEmpty())
    <div class="mb-5 rounded-xl bg-amber-50/90 px-4 py-3 text-xs">
        <div class="font-bold text-amber-950">Parameter SOP perlu dilengkapi sebelum penentuan prioritas berjalan penuh:</div>
        <div class="mt-1 flex flex-wrap gap-x-5 gap-y-1">
            @foreach ($failedChecks as $fc)
                <a href="{{ route($fc['route']) }}" class="font-semibold text-amber-900 underline decoration-amber-400 underline-offset-2 hover:text-zinc-950">
                    • {{ $fc['label'] }} ({{ $fc['detail'] }}) →
                </a>
            @endforeach
        </div>
    </div>
@endif

{{-- 1. UNIFIED 5-PHASE BPBD OPERATIONAL FLOW BAR --}}
<section class="surface mb-6 overflow-hidden">
    <div class="grid grid-cols-1 divide-y divide-zinc-200 sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-5 lg:divide-x">
        {{-- Phase 1: Operasi --}}
        <a href="{{ route('operasi.index') }}" class="group relative flex flex-col justify-between p-4 transition hover:bg-zinc-50/80">
            <div class="flex items-center justify-between">
                <span class="font-mono text-[10px] font-bold tracking-wider text-zinc-400 uppercase group-hover:text-[#c2410c]">Operasi</span>
                <span class="h-2 w-2 rounded-full {{ $operasi?->status === 'aktif' ? 'bg-red-600' : 'bg-zinc-400' }}"></span>
            </div>
            <div class="mt-2 font-mono text-lg font-bold text-zinc-950">{{ $operasi?->kode ?? '—' }}</div>
            <div class="mt-1 truncate text-[11px] text-zinc-500">{{ $operasi?->wilayah ?? 'Belum ada operasi' }}</div>
            <span class="pointer-events-none absolute top-1/2 -right-2.5 z-10 hidden h-5 w-5 -translate-y-1/2 items-center justify-center rounded-full border border-zinc-200 bg-white font-mono text-[10px] text-zinc-400 lg:flex">›</span>
        </a>

        {{-- Phase 2: Kaji Cepat TRC --}}
        <a href="{{ route('posko.index') }}" class="group relative flex flex-col justify-between p-4 transition hover:bg-zinc-50/80">
            <div class="flex items-center justify-between">
                <span class="font-mono text-[10px] font-bold tracking-wider text-zinc-400 uppercase group-hover:text-[#c2410c]">Kaji Cepat TRC</span>
                <span class="h-2 w-2 rounded-full {{ $totalLokasiOperasi > 0 ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="font-mono text-2xl font-bold text-zinc-950 tabular-nums">{{ $totalLokasiOperasi }}</span>
                <span class="text-xs text-zinc-500">kelurahan/posko</span>
            </div>
            <div class="mt-1 font-mono text-[11px] text-zinc-500 tabular-nums">
                {{ $arasReady ? number_format($arasSnapshot['total_pengungsi'], 0, ',', '.') . ' pengungsi' : 'Menunggu laporan' }}
            </div>
            <span class="pointer-events-none absolute top-1/2 -right-2.5 z-10 hidden h-5 w-5 -translate-y-1/2 items-center justify-center rounded-full border border-zinc-200 bg-white font-mono text-[10px] text-zinc-400 lg:flex">›</span>
        </a>

        {{-- Phase 3: Prioritas ARAS --}}
        <a href="{{ route('aras.index') }}" class="group relative flex flex-col justify-between p-4 transition hover:bg-zinc-50/80">
            <div class="flex items-center justify-between">
                <span class="font-mono text-[10px] font-bold tracking-wider text-zinc-400 uppercase group-hover:text-[#c2410c]">Prioritas Kloter 1</span>
                <span class="h-2 w-2 rounded-full {{ ($kloter1Summary['count'] ?? 0) > 0 ? 'bg-red-600' : 'bg-emerald-500' }}"></span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="font-mono text-2xl font-bold tabular-nums {{ ($kloter1Summary['count'] ?? 0) > 0 ? 'text-red-700' : 'text-zinc-950' }}">{{ $kloter1Summary['count'] ?? 0 }}</span>
                <span class="text-xs text-zinc-500">lokasi darurat</span>
            </div>
            <div class="mt-1 font-mono text-[11px] text-zinc-500 tabular-nums">
                {{ number_format($kloter1Summary['pengungsi'] ?? 0, 0, ',', '.') }} jiwa · Ki ≥ 70%
            </div>
            <span class="pointer-events-none absolute top-1/2 -right-2.5 z-10 hidden h-5 w-5 -translate-y-1/2 items-center justify-center rounded-full border border-zinc-200 bg-white font-mono text-[10px] text-zinc-400 lg:flex">›</span>
        </a>

        {{-- Phase 4: Armada Dalam Perjalanan --}}
        <a href="{{ route('pengiriman.index', ['status' => 'dalam_perjalanan']) }}" class="group relative flex flex-col justify-between p-4 transition hover:bg-zinc-50/80">
            <div class="flex items-center justify-between">
                <span class="font-mono text-[10px] font-bold tracking-wider text-zinc-400 uppercase group-hover:text-[#c2410c]">Armada Aktif</span>
                <span class="h-2 w-2 rounded-full {{ $dispatchStats['dalam_perjalanan'] > 0 ? 'bg-amber-500' : 'bg-zinc-300' }}"></span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="font-mono text-2xl font-bold text-zinc-950 tabular-nums">{{ $dispatchStats['dalam_perjalanan'] }}</span>
                <span class="text-xs text-zinc-500">di perjalanan</span>
            </div>
            <div class="mt-1 font-mono text-[11px] text-zinc-500 tabular-nums">
                {{ $dispatchStats['menunggu'] }} lokasi belum tersuplai
            </div>
            <span class="pointer-events-none absolute top-1/2 -right-2.5 z-10 hidden h-5 w-5 -translate-y-1/2 items-center justify-center rounded-full border border-zinc-200 bg-white font-mono text-[10px] text-zinc-400 lg:flex">›</span>
        </a>

        {{-- Phase 5: Logistik Tersalurkan --}}
        <a href="{{ route('pengiriman.index', ['status' => 'diterima']) }}" class="group flex flex-col justify-between bg-zinc-900 p-4 text-white transition hover:bg-zinc-800 sm:col-span-2 lg:col-span-1">
            <div class="flex items-center justify-between">
                <span class="font-mono text-[10px] font-bold tracking-wider text-emerald-400 uppercase">Tersalurkan</span>
                <span class="font-mono text-xs text-zinc-400 group-hover:text-white">→</span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="font-mono text-2xl font-bold text-white tabular-nums">{{ number_format($dispatchStats['total_beras_kg'], 0, ',', '.') }}</span>
                <span class="text-xs text-zinc-300">kg beras</span>
            </div>
            <div class="mt-1 font-mono text-[11px] text-zinc-400 tabular-nums">
                {{ $dispatchStats['diterima'] }} pengiriman selesai
            </div>
        </a>
    </div>
</section>

{{-- 2. CORE OPERATIONAL ROW: Priority Dispatch Queue (7 cols) + Fleet Activity & SOP Health (5 cols) --}}
<div class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-12">
    {{-- Left: Actionable Top 5 Priority Queue --}}
    <div class="surface flex flex-col justify-between p-5 xl:col-span-7">
        <div>
            <div class="mb-4 flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-zinc-950">Antrean Prioritas Distribusi Teratas</h2>
                    <p class="mt-0.5 text-xs text-zinc-500">Diurutkan otomatis berdasarkan skor kedaruratan AHP + ARAS. Klik <strong>Kirim</strong> untuk menerbitkan Surat Perintah Pengiriman.</p>
                </div>
                <a href="{{ route('aras.index') }}" class="text-xs font-semibold text-[#c2410c] hover:underline">
                    Semua {{ $totalLokasiOperasi }} lokasi →
                </a>
            </div>

            @if ($arasReady && ! empty($topRankings))
                <div class="divide-y divide-zinc-100">
                    @foreach ($topRankings as $r)
                        @php
                            $alt = $r['alternatif'];
                            $kl = $r['kloter'];
                            $barHex = match ($kl?->warna) {
                                'rose' => '#dc2626',
                                'amber' => '#d97706',
                                'emerald' => '#059669',
                                default => '#52525b',
                            };
                        @endphp
                        <div class="py-3 first:pt-0 last:pb-0">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-xs font-bold text-[#c2410c]">#{{ $r['rank'] }}</span>
                                        <span class="text-[13px] font-bold text-zinc-950">{{ $alt->nama }}</span>
                                        <span class="font-mono text-[10px] text-zinc-400">{{ $alt->kode }}</span>
                                        @if ($alt->kecamatan)
                                            <span class="text-[11px] text-zinc-400">· {{ $alt->kecamatan }}</span>
                                        @endif
                                    </div>
                                    <div class="mt-1.5 flex items-center gap-3">
                                        <div class="h-1.5 max-w-xs flex-1 overflow-hidden rounded-full bg-zinc-100">
                                            <div class="h-full rounded-full" style="width: {{ min(100, $r['score_percent']) }}%; background-color: {{ $barHex }}"></div>
                                        </div>
                                        <span class="font-mono text-xs font-bold text-zinc-950 tabular-nums">{{ number_format($r['score_percent'], 2, ',', '.') }}%</span>
                                        <span class="font-mono text-[10px] font-semibold" style="color: {{ $barHex }}">{{ $kl?->kode ?? '-' }}</span>
                                    </div>
                                    <div class="mt-1 flex flex-wrap gap-x-3 gap-y-0.5 font-mono text-[10px] text-zinc-500 tabular-nums">
                                        <span>{{ number_format($alt->jumlah_pengungsi, 0, ',', '.') }} pengungsi</span>
                                        @foreach ($kriteriasAktif->take(4) as $k)
                                            <span>{{ $k->kode }}: <strong class="text-zinc-700">{{ rtrim(rtrim(number_format($r['raw'][$k->id], 2, ',', '.'), '0'), ',') }} {{ $k->satuan }}</strong></span>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="flex shrink-0 items-center gap-2">
                                    @if ($alt->status_distribusi === \App\Models\Alternatif::STATUS_DIKIRIM && $r['active_shipment'])
                                        <a href="{{ route('pengiriman.show', $r['active_shipment']) }}"
                                           class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-700 hover:underline">
                                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                            <span>Di Jalan</span>
                                        </a>
                                    @else
                                        @if ($alt->status_distribusi === \App\Models\Alternatif::STATUS_TERSUPLAI)
                                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700">
                                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                                                Tersuplai
                                            </span>
                                        @endif
                                        <a href="{{ route('pengiriman.create', ['operasi_id' => $operasi->id, 'alternatif_id' => $alt->id]) }}"
                                           class="rounded-md bg-zinc-900 px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-[#c2410c]">
                                            Kirim →
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="rounded-lg bg-zinc-50 px-6 py-8 text-center">
                    <div class="text-sm font-bold text-zinc-900">
                        {{ $operasi ? "Operasi {$operasi->kode} belum memiliki laporan posko" : 'Belum ada operasi bencana aktif' }}
                    </div>
                    <p class="mx-auto mt-1 max-w-md text-xs text-zinc-500">
                        Catat laporan kaji cepat TRC pertama atau impor file CSV agar peringkat prioritas ARAS otomatis terhitung untuk operasi ini.
                    </p>
                    <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                        <a href="{{ route('posko.create', $operasi ? ['operasi_id' => $operasi->id] : []) }}"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-[#c2410c] px-4 py-2 text-xs font-semibold text-white hover:bg-[#9a3412]">
                            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                            <span>Catat Posko Pertama</span>
                        </a>
                        <a href="{{ route('posko.index', $operasi ? ['operasi_id' => $operasi->id] : []) }}"
                           class="rounded-lg border border-zinc-200 bg-white px-4 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-100">
                            Buka Posko &amp; Import CSV
                        </a>
                    </div>
                </div>
            @endif
        </div>

        {{-- Kloter Proportional Bar (Clean, Zero Clipping!) --}}
        @if ($arasReady && ! empty($arasSnapshot['kloter_summary']))
            @php
                $klBarBg = [
                    'rose' => 'bg-red-600',
                    'amber' => 'bg-amber-400',
                    'emerald' => 'bg-emerald-600',
                    'sky' => 'bg-sky-600',
                    'indigo' => 'bg-indigo-600',
                    'slate' => 'bg-zinc-500',
                ];
            @endphp
            <div class="mt-5 border-t border-zinc-100 pt-4">
                <div class="mb-2 flex items-center justify-between text-[11px] text-zinc-500">
                    <span class="font-semibold text-zinc-700">Proporsi Kloter Distribusi ({{ count($arasSnapshot['rankings']) }} lokasi)</span>
                    <a href="{{ route('kloter.index') }}" class="text-[#c2410c] hover:underline">Atur Ambang</a>
                </div>
                <div class="flex h-3 w-full overflow-hidden rounded-full bg-zinc-100">
                    @foreach ($arasSnapshot['kloter_summary'] as $ks)
                        @if ($ks['count'] > 0)
                            <div class="h-full {{ $klBarBg[$ks['kloter']->warna] ?? 'bg-zinc-500' }}"
                                 style="width: {{ max(4, $ks['percent_lokasi']) }}%"
                                 title="{{ $ks['kloter']->nama }}: {{ $ks['count'] }} lokasi"></div>
                        @endif
                    @endforeach
                </div>
                <div class="mt-2.5 flex flex-wrap gap-x-5 gap-y-1 text-xs">
                    @foreach ($arasSnapshot['kloter_summary'] as $ks)
                        <div class="inline-flex items-center gap-1.5">
                            <span class="h-2 w-2 rounded-full {{ $klBarBg[$ks['kloter']->warna] ?? 'bg-zinc-500' }}"></span>
                            <strong class="font-mono text-zinc-900">{{ $ks['kloter']->kode }}:</strong>
                            <span class="text-zinc-700">{{ $ks['count'] }} lokasi</span>
                            <span class="font-mono text-[11px] text-zinc-400">({{ number_format($ks['pengungsi'], 0, ',', '.') }} jiwa)</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- Right Column: Live Fleet Activity + SOP Weight & CR Health --}}
    <div class="space-y-5 xl:col-span-5">
        {{-- Fleet & Dispatch Activity --}}
        <div class="surface p-5">
            <div class="mb-3 flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-bold text-zinc-900">Aktivitas Pengiriman &amp; Armada</h3>
                    <p class="text-[11px] text-zinc-500">Konfirmasi terima otomatis menambah stok (C3) posko</p>
                </div>
                <a href="{{ route('pengiriman.index') }}" class="text-xs font-semibold text-[#c2410c] hover:underline">Semua →</a>
            </div>

            @if ($dispatchStats['recent']->isNotEmpty())
                <div class="divide-y divide-zinc-100">
                    @foreach ($dispatchStats['recent'] as $ship)
                        <div class="flex items-center justify-between gap-2 py-2.5 first:pt-0 last:pb-0 text-xs">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <a href="{{ route('pengiriman.show', $ship) }}" class="font-mono text-[11px] font-bold text-zinc-900 hover:text-[#c2410c]">{{ $ship->nomor_spp }}</a>
                                    <span class="truncate font-semibold text-zinc-700">· {{ $ship->alternatif?->nama }}</span>
                                </div>
                                <div class="mt-0.5 font-mono text-[10px] text-zinc-400">
                                    {{ number_format($ship->volume_beras_kg, 0, ',', '.') }} kg beras · {{ $ship->armada }}
                                    @if ($ship->c3_sebelum !== null && $ship->c3_sesudah !== null)
                                        · <span class="text-emerald-700">C3 {{ number_format($ship->c3_sebelum, 2, ',', '.') }}→{{ number_format($ship->c3_sesudah, 2, ',', '.') }} hr</span>
                                    @endif
                                </div>
                            </div>
                            <span class="shrink-0 inline-flex items-center gap-1 font-mono text-[10px] font-bold {{ $ship->status === 'diterima' ? 'text-emerald-700' : ($ship->status === 'dalam_perjalanan' ? 'text-amber-700' : 'text-zinc-400') }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $ship->status === 'diterima' ? 'bg-emerald-600' : ($ship->status === 'dalam_perjalanan' ? 'bg-amber-500' : 'bg-zinc-400') }}"></span>
                                {{ $ship->status_label }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="rounded-lg bg-zinc-50 px-4 py-4 text-xs text-zinc-500">
                    Belum ada armada yang diberangkatkan pada operasi ini. Pilih lokasi Kloter 1 di sebelah kiri lalu klik <strong>Kirim →</strong>.
                </div>
            @endif
        </div>

        {{-- Compact SOP Weight & CR Meter --}}
        <x-cr-gauge
            :cr="$ahp['cr']"
            :cr-limit="$ahp['cr_limit']"
            :is-consistent="$ahp['is_consistent']"
            :lambda-max="$ahp['lambda_max']"
            :ci="$ahp['ci']"
            :ri="$ahp['ri']"
            :n="$ahp['n']"
        />

        {{-- Compact Weight Composition Strip --}}
        <div class="surface p-5">
            <div class="mb-2.5 flex items-center justify-between">
                <h3 class="text-xs font-bold text-zinc-900">Komposisi Bobot Kriteria (AHP)</h3>
                <a href="{{ route('ahp.index') }}" class="text-xs font-semibold text-[#c2410c] hover:underline">Ubah Bobot →</a>
            </div>
            <div class="flex h-6 w-full overflow-hidden rounded-md">
                @foreach ($sortedByWeight as $idx => $k)
                    @php
                        $wPct = ((float) $k->bobot_evn) * 100;
                        $color = $barPalette[$idx % count($barPalette)];
                    @endphp
                    @if ($wPct > 0)
                        <div class="flex items-center justify-center px-1 font-mono text-[10px] font-bold text-white"
                             style="width: {{ $wPct }}%; background-color: {{ $color }};"
                             title="{{ $k->kode }} ({{ $k->nama }}): {{ number_format($wPct, 2, ',', '.') }}%">
                            @if ($wPct >= 10)
                                <span>{{ $k->kode }} {{ number_format($wPct, 0) }}%</span>
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>
            <div class="mt-2.5 space-y-1.5 text-xs">
                @foreach ($sortedByWeight as $idx => $k)
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-xs" style="background-color: {{ $barPalette[$idx % count($barPalette)] }}"></span>
                            <span class="font-mono font-bold text-zinc-900">{{ $k->kode }}</span>
                            <span class="truncate text-zinc-600">{{ $k->nama }}</span>
                        </div>
                        <span class="shrink-0 font-mono font-bold text-zinc-950 tabular-nums">{{ number_format($k->bobot_evn * 100, 2, ',', '.') }}%</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

{{-- 3. VISUAL SEVERITY SPECTRUM (SOP Reference) --}}
<section class="surface p-5">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-2">
        <div>
            <h2 class="text-sm font-bold text-zinc-950">Standar Konversi Kaji Cepat → Skala 1–5</h2>
            <p class="mt-0.5 text-xs text-zinc-500">Acuan standar konversi lapangan saat ini. Perubahan rentang langsung memengaruhi perhitungan prioritas seluruh operasi.</p>
        </div>
        <div class="flex items-center gap-3 text-xs">
            <a href="{{ route('sub-kriteria.index') }}" class="font-semibold text-[#c2410c] hover:underline">Kelola Skala →</a>
            <form action="{{ route('parameter.reset-all') }}" method="POST"
                  onsubmit="return confirm('Pulihkan seluruh standar SOP & data operasi utama BPBD ke kondisi awal?')">
                @csrf
                <button type="submit" class="font-medium text-zinc-400 hover:text-red-600">Reset Standar</button>
            </form>
        </div>
    </div>

    <div class="space-y-4">
        @foreach ($kriteriasAktif as $k)
            <x-scale-spectrum :kriteria="$k" compact />
        @endforeach
    </div>
</section>
@endsection
