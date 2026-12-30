@extends('layouts.app')

@section('title', 'Pembobotan AHP & Uji Konsistensi')
@section('page_title', 'Pembobotan AHP & Uji Konsistensi (' . $ahp['n'] . ' × ' . $ahp['n'] . ')')
@section('page_subtitle', 'Atur perbandingan berpasangan antar kriteria — meteran CR dan bobot prioritas langsung terhitung real-time')

@section('content')
@php
    $kriterias = $ahp['kriterias'];
    $n = $ahp['n'];
    $pairCount = $n > 1 ? (int) (($n * ($n - 1)) / 2) : 0;
    $barPalette = ['#18181b', '#c2410c', '#0369a1', '#0f766e', '#6d28d9', '#b45309', '#be123c', '#3f6212', '#1d4ed8', '#334155'];
    $ahpClientConfig = [
        'ids' => $kriterias->pluck('id')->values()->all(),
        'codes' => $kriterias->pluck('kode', 'id')->all(),
        'names' => $kriterias->pluck('nama', 'id')->all(),
        'riTable' => $riTable,
        'crLimit' => (float) $ahp['cr_limit'],
    ];
    $defaultTab = $n > 4 ? 'pairs' : 'matrix';
@endphp

@if ($n < 2)
    <div class="rounded-xl bg-amber-50/90 p-5 text-sm text-zinc-800">
        Minimal diperlukan <strong>2 kriteria aktif</strong> untuk menyusun matriks perbandingan AHP.
        Silakan tambah atau aktifkan kriteria di <a href="{{ route('kriteria.index') }}" class="font-bold text-[#c2410c] underline">Kriteria Penilaian</a>.
    </div>
@else
    {{-- 1. LIVE VISUAL TELEMETRY ROW: Calibrated CR Meter + Live Weight Composition --}}
    <div class="mb-6 grid grid-cols-1 gap-5 xl:grid-cols-12">
        <div class="xl:col-span-5">
            <x-cr-gauge
                :cr="$ahp['cr']"
                :cr-limit="$ahp['cr_limit']"
                :is-consistent="$ahp['is_consistent']"
                :lambda-max="$ahp['lambda_max']"
                :ci="$ahp['ci']"
                :ri="$ahp['ri']"
                :n="$n"
                live
            />
        </div>

        <div class="surface flex flex-col justify-between p-5 xl:col-span-7">
            <div>
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <div>
                        <div class="text-xs font-bold text-zinc-900">Pratinjau Bobot Prioritas (EVN Eksak)</div>
                        <div class="mt-0.5 text-xs text-zinc-500">Bergerak real-time saat nilai perbandingan di bawah diubah.</div>
                    </div>
                    <span class="font-mono text-[11px] font-semibold text-zinc-400">{{ $n }} × {{ $n }} · {{ $pairCount }} pasangan</span>
                </div>

                {{-- Live-Morphing Stacked Bar --}}
                <div class="mt-4 flex h-6 w-full overflow-hidden rounded-full bg-zinc-100">
                    @foreach ($kriterias as $idx => $k)
                        @php $pct = ($ahp['evn'][$k->id] ?? 0) * 100; @endphp
                        <div data-live-stack-seg="{{ $k->id }}"
                             class="flex items-center justify-center overflow-hidden px-1 font-mono text-[10px] font-bold text-white transition-all duration-200"
                             style="width: {{ $pct }}%; background-color: {{ $barPalette[$idx % count($barPalette)] }};"
                             title="{{ $k->kode }}">
                            <span data-live-stack-label="{{ $k->id }}" class="truncate">
                                {{ $pct >= 11 ? $k->kode . ' ' . number_format($pct, 1, ',', '.') . '%' : ($pct >= 6 ? $k->kode : '') }}
                            </span>
                        </div>
                    @endforeach
                </div>

                {{-- Clean Per-Criterion Weight List (Zero inner box clutter) --}}
                <div class="mt-4 grid grid-cols-1 gap-x-6 gap-y-2.5 sm:grid-cols-2">
                    @foreach ($kriterias as $idx => $k)
                        @php $pct = ($ahp['evn'][$k->id] ?? 0) * 100; @endphp
                        <div>
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="flex min-w-0 items-center gap-1.5" title="{{ $k->nama }}">
                                    <span class="h-2 w-2 shrink-0 rounded-full" style="background-color: {{ $barPalette[$idx % count($barPalette)] }}"></span>
                                    <span class="font-mono font-bold text-zinc-950">{{ $k->kode }}</span>
                                    <span class="truncate text-zinc-500">{{ \Illuminate\Support\Str::limit($k->nama, 22) }}</span>
                                </span>
                                <span data-live-evn-pct="{{ $k->id }}" class="shrink-0 font-mono font-bold text-zinc-950 tabular-nums">
                                    {{ number_format($pct, 2, ',', '.') }}%
                                </span>
                            </div>
                            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-zinc-100">
                                <div data-live-evn-bar="{{ $k->id }}"
                                     class="h-full rounded-full transition-all duration-200"
                                     style="width: {{ min(100, $pct) }}%; background-color: {{ $barPalette[$idx % count($barPalette)] }};"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Inconsistency Diagnostic Hints (Only shown when CR > limit) --}}
    @if (! empty($ahp['inconsistency_hints']))
        <div class="mb-6 rounded-xl bg-red-50/90 p-4 text-xs">
            <div class="font-bold text-red-900">Pasangan Paling Memicu Ketidakkonsistenan (CR &gt; {{ number_format($ahp['cr_limit'] * 100, 0) }}%)</div>
            <p class="mt-0.5 text-zinc-600">Sesuaikan pasangan berikut agar selaras dengan perbandingan kriteria lainnya:</p>
            <div class="mt-2.5 grid grid-cols-1 gap-2 sm:grid-cols-3">
                @foreach ($ahp['inconsistency_hints'] as $hint)
                    <div class="rounded-lg bg-white px-3 py-2">
                        <div class="font-mono font-bold text-zinc-950">{{ $hint['row_kode'] }} vs {{ $hint['col_kode'] }}</div>
                        <div class="mt-0.5 font-mono text-[11px] text-zinc-600 tabular-nums">
                            Saat ini <strong>{{ number_format($hint['actual'], 2, ',', '.') }}</strong> · Saran ≈ <strong class="text-emerald-700">{{ number_format($hint['suggested'], 2, ',', '.') }}</strong>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- 2. PRIMARY FOCUS: PAIRWISE COMPARISON EDITOR --}}
    <div id="ahp-editor-root"
         data-ahp-config='@json($ahpClientConfig)'
         class="surface mb-6 p-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex rounded-lg border border-zinc-200 bg-zinc-50 p-0.5 text-xs font-semibold">
                <button type="button" data-ahp-tab="matrix"
                        class="rounded-md px-3.5 py-1.5 transition {{ $defaultTab === 'matrix' ? 'bg-zinc-900 text-white' : 'text-zinc-600 hover:text-zinc-900' }}">
                    Matriks {{ $n }}×{{ $n }}
                </button>
                <button type="button" data-ahp-tab="pairs"
                        class="rounded-md px-3.5 py-1.5 transition {{ $defaultTab === 'pairs' ? 'bg-zinc-900 text-white' : 'text-zinc-600 hover:text-zinc-900' }}">
                    Daftar Pasangan ({{ $pairCount }})
                </button>
            </div>

            <div class="flex items-center gap-3">
                <span class="hidden font-mono text-[10px] text-zinc-400 md:inline">
                    &gt; 1 Baris lebih penting · 1 Sama · &lt; 1 Kolom lebih penting
                </span>
                <div class="relative" data-dropdown>
                    <button type="button" data-dropdown-trigger aria-label="Opsi matriks AHP"
                            class="flex h-8 w-8 items-center justify-center rounded-lg border border-zinc-200 bg-white text-zinc-500 hover:bg-zinc-100 hover:text-zinc-950">
                        <i data-lucide="more-horizontal" class="h-4 w-4"></i>
                    </button>
                    <div data-dropdown-menu
                         class="hidden absolute right-0 z-30 mt-1.5 w-48 overflow-hidden rounded-xl border border-zinc-200 bg-white p-1 shadow-xl shadow-zinc-950/10">
                        <a href="{{ route('kriteria.create') }}"
                           class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-zinc-700 hover:bg-zinc-50 hover:text-zinc-950">
                            <i data-lucide="plus" class="h-3.5 w-3.5 text-zinc-400"></i>
                            <span>Tambah Kriteria</span>
                        </a>
                        <div class="my-1 border-t border-zinc-100"></div>
                        <form action="{{ route('ahp.reset') }}" method="POST"
                              onsubmit="return confirm('Reset nilai perbandingan matriks AHP aktif ke default?')">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-semibold text-red-600 hover:bg-red-50">
                                <i data-lucide="rotate-ccw" class="h-3.5 w-3.5"></i>
                                <span>Reset Matriks AHP</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <form action="{{ route('ahp.update-matrix') }}" method="POST">
            @csrf
            @method('PUT')

            {{-- TAB A: Classic n×n Matrix --}}
            <div id="ahp-panel-matrix" class="{{ $defaultTab === 'matrix' ? '' : 'hidden' }} overflow-x-auto rounded-lg border border-zinc-200">
                <table class="min-w-full divide-y divide-zinc-200 text-xs">
                    <thead class="bg-zinc-900 text-white">
                        <tr>
                            <th class="sticky left-0 z-10 min-w-36 bg-zinc-900 px-3.5 py-2.5 text-left font-mono text-[11px] font-semibold">Kriteria</th>
                            @foreach ($kriterias as $col)
                                <th class="min-w-40 px-2.5 py-2.5 text-center font-semibold">
                                    <div class="font-mono text-xs">{{ $col->kode }}</div>
                                    <div class="truncate text-[10px] font-normal text-zinc-400" title="{{ $col->nama }}">{{ \Illuminate\Support\Str::limit($col->nama, 18) }}</div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200">
                        @foreach ($kriterias as $rIdx => $row)
                            <tr>
                                <td class="sticky left-0 z-10 bg-zinc-50 px-3.5 py-2.5 font-bold text-zinc-950">
                                    <div class="font-mono">{{ $row->kode }}</div>
                                    <div class="text-[10px] font-normal text-zinc-500" title="{{ $row->nama }}">{{ \Illuminate\Support\Str::limit($row->nama, 20) }}</div>
                                </td>
                                @foreach ($kriterias as $cIdx => $col)
                                    @php
                                        $val = $ahp['matrix'][$row->id][$col->id] ?? 1.0;
                                        $pairKey = $row->id . '_' . $col->id;
                                        $mirrorKey = $col->id . '_' . $row->id;
                                    @endphp
                                    @if ($rIdx === $cIdx)
                                        <td class="bg-zinc-100 px-3 py-2.5 text-center font-mono font-bold text-zinc-400 tabular-nums">1,0000</td>
                                    @elseif ($rIdx < $cIdx)
                                        <td class="bg-orange-50/40 px-2 py-2">
                                            <div class="space-y-1">
                                                <select data-ahp-preset-for="pair-{{ $pairKey }}"
                                                        data-sync-preset="{{ $pairKey }}"
                                                        class="w-full rounded border border-zinc-200 bg-white px-2 py-1 text-[11px] text-zinc-700 focus:border-[#c2410c] focus:outline-none">
                                                    <option value="">Skala Saaty...</option>
                                                    @foreach ($presets as $preset)
                                                        <option value="{{ $preset['value'] }}" @selected(abs($val - $preset['value']) < 0.002)>
                                                            {{ $preset['label'] }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <input type="number"
                                                       id="pair-{{ $pairKey }}"
                                                       name="pairs[{{ $pairKey }}]"
                                                       data-ahp-pair="{{ $pairKey }}"
                                                       step="0.0001" min="0.1111" max="9" required
                                                       value="{{ rtrim(rtrim(number_format($val, 4, '.', ''), '0'), '.') }}"
                                                       class="w-full rounded border border-orange-300 bg-white px-2 py-1 text-center font-mono text-xs font-bold text-zinc-950 tabular-nums focus:border-[#c2410c] focus:outline-none">
                                            </div>
                                        </td>
                                    @else
                                        <td class="bg-zinc-50/60 px-3 py-2.5 text-center font-mono text-zinc-500 tabular-nums">
                                            <span data-ahp-reciprocal="{{ $mirrorKey }}" class="font-semibold text-zinc-700">{{ number_format($val, 4, ',', '.') }}</span>
                                            <div class="text-[9px] text-zinc-400">1 / a</div>
                                        </td>
                                    @endif
                                @endforeach
                            </tr>
                        @endforeach
                        <tr class="bg-zinc-100 font-mono font-bold text-zinc-900">
                            <td class="sticky left-0 z-10 bg-zinc-100 px-3.5 py-2.5">Jumlah Kolom</td>
                            @foreach ($kriterias as $col)
                                <td class="px-3 py-2.5 text-center tabular-nums" data-live-colsum="{{ $col->id }}">
                                    {{ number_format($ahp['column_sums'][$col->id] ?? 0, 4, ',', '.') }}
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- TAB B: Visual Tug-of-War Pairwise List --}}
            <div id="ahp-panel-pairs" class="{{ $defaultTab === 'pairs' ? '' : 'hidden' }} divide-y divide-zinc-100">
                @for ($i = 0; $i < $n; $i++)
                    @for ($j = $i + 1; $j < $n; $j++)
                        @php
                            $row = $kriterias[$i];
                            $col = $kriterias[$j];
                            $val = $ahp['matrix'][$row->id][$col->id] ?? 1.0;
                            $pairKey = $row->id . '_' . $col->id;
                        @endphp
                        <div class="py-3.5 first:pt-0 last:pb-0">
                            <div class="grid grid-cols-1 items-center gap-3 lg:grid-cols-12">
                                <div class="lg:col-span-5">
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <span class="font-bold text-zinc-950">
                                            <span class="font-mono text-[#c2410c]">{{ $row->kode }}</span>
                                            <span class="ml-1">{{ \Illuminate\Support\Str::limit($row->nama, 20) }}</span>
                                        </span>
                                        <span class="text-right font-bold text-zinc-950">
                                            <span class="mr-1">{{ \Illuminate\Support\Str::limit($col->nama, 20) }}</span>
                                            <span class="font-mono text-zinc-500">{{ $col->kode }}</span>
                                        </span>
                                    </div>
                                    <div class="relative mt-2 h-1.5 w-full overflow-hidden rounded-full bg-zinc-100">
                                        <div class="pointer-events-none absolute top-0 bottom-0 left-1/2 w-px bg-zinc-400"></div>
                                        <div data-pair-tug="{{ $pairKey }}"
                                             class="absolute top-0 bottom-0 rounded-full bg-[#c2410c] transition-all duration-150"
                                             style="left: 50%; width: 4%;"></div>
                                    </div>
                                    <div data-pair-meaning="{{ $pairKey }}" class="mt-1 font-mono text-[10px] font-semibold text-zinc-500"></div>
                                </div>

                                <div class="lg:col-span-5">
                                    <select data-pair-mirror-select="{{ $pairKey }}"
                                            class="w-full rounded-md border border-zinc-200 bg-white px-2.5 py-1.5 text-xs text-zinc-800 focus:border-zinc-900 focus:outline-none">
                                        <option value="">Nilai kustom...</option>
                                        @foreach ($presets as $preset)
                                            <option value="{{ $preset['value'] }}" @selected(abs($val - $preset['value']) < 0.002)>
                                                {{ $preset['label'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="lg:col-span-2">
                                    <input type="number" step="0.0001" min="0.1111" max="9"
                                           data-pair-mirror-input="{{ $pairKey }}"
                                           value="{{ rtrim(rtrim(number_format($val, 4, '.', ''), '0'), '.') }}"
                                           class="w-full rounded-md border border-zinc-300 bg-white px-2.5 py-1.5 text-center font-mono text-xs font-bold tabular-nums focus:border-[#c2410c] focus:outline-none">
                                </div>
                            </div>
                        </div>
                    @endfor
                @endfor
            </div>

            <div class="mt-5 flex justify-end border-t border-zinc-100 pt-4">
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-[#c2410c] px-5 py-2 text-xs font-semibold text-white hover:bg-[#9a3412]">
                    <i data-lucide="save" class="h-3.5 w-3.5"></i>
                    <span>Simpan &amp; Terapkan Bobot AHP</span>
                </button>
            </div>
        </form>
    </div>

    {{-- 3. COLLAPSIBLE MATHEMATICAL AUDIT REFERENCE (Keeps primary view uncluttered!) --}}
    <details class="surface group overflow-hidden">
        <summary class="flex cursor-pointer list-none items-center justify-between px-5 py-3.5 text-xs font-bold text-zinc-800 transition hover:bg-zinc-50">
            <span>Rincian Audit Matriks Normalisasi EVN &amp; Tabel RI Saaty (n = {{ $n }}, RI = {{ number_format($ahp['ri'], 2, ',', '.') }})</span>
            <i data-lucide="chevron-down" class="h-4 w-4 text-zinc-400 transition-transform group-open:rotate-180"></i>
        </summary>

        <div class="space-y-6 border-t border-zinc-100 p-5">
            <div>
                <h3 class="text-xs font-bold text-zinc-950">Matriks Normalisasi &amp; Eigen Vector Normalisasi (EVN Eksak)</h3>
                <p class="mt-0.5 mb-3 text-xs text-zinc-500">Tiap sel dibagi jumlah kolomnya, lalu rata-rata baris menjadi bobot prioritas EVN Eksak.</p>
                <div class="overflow-x-auto rounded-lg border border-zinc-200">
                    <table class="min-w-full divide-y divide-zinc-100 font-mono text-xs tabular-nums">
                        <thead class="bg-zinc-50 text-[10px] font-semibold text-zinc-500 uppercase">
                            <tr>
                                <th class="sticky left-0 bg-zinc-50 px-3.5 py-2.5 text-left">Kode &amp; Kriteria</th>
                                @foreach ($kriterias as $col)
                                    <th class="px-2.5 py-2.5 text-right">{{ $col->kode }}</th>
                                @endforeach
                                <th class="bg-zinc-100 px-3 py-2.5 text-right text-zinc-700">Σ Baris</th>
                                <th class="bg-emerald-50 px-3 py-2.5 text-right text-emerald-900">EVN</th>
                                <th class="bg-emerald-50 px-3 py-2.5 text-right text-emerald-900">Persen</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 bg-white">
                            @foreach ($kriterias as $row)
                                <tr>
                                    <td class="sticky left-0 bg-white px-3.5 py-2 font-sans">
                                        <span class="font-mono font-bold text-zinc-950">{{ $row->kode }}</span>
                                        <span class="ml-1.5 text-zinc-500">{{ \Illuminate\Support\Str::limit($row->nama, 28) }}</span>
                                    </td>
                                    @foreach ($kriterias as $col)
                                        <td class="px-2.5 py-2 text-right text-zinc-500">{{ number_format($ahp['normalized'][$row->id][$col->id] ?? 0, 4, ',', '.') }}</td>
                                    @endforeach
                                    <td class="bg-zinc-50 px-3 py-2 text-right font-semibold text-zinc-700">{{ number_format($ahp['row_sums'][$row->id] ?? 0, 4, ',', '.') }}</td>
                                    <td class="bg-emerald-50/50 px-3 py-2 text-right font-bold text-emerald-950">{{ number_format($ahp['evn'][$row->id] ?? 0, 4, ',', '.') }}</td>
                                    <td class="bg-emerald-50/50 px-3 py-2 text-right font-bold text-emerald-700">{{ number_format(($ahp['evn'][$row->id] ?? 0) * 100, 2, ',', '.') }}%</td>
                                </tr>
                            @endforeach
                            <tr class="bg-zinc-100 font-bold text-zinc-950">
                                <td class="sticky left-0 bg-zinc-100 px-3.5 py-2">TOTAL</td>
                                @foreach ($kriterias as $col)
                                    <td class="px-2.5 py-2 text-right">1,0000</td>
                                @endforeach
                                <td class="px-3 py-2 text-right">{{ number_format($n, 4, ',', '.') }}</td>
                                <td class="px-3 py-2 text-right">1,0000</td>
                                <td class="px-3 py-2 text-right">100,00%</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div>
                <div class="mb-2 flex items-center justify-between text-xs">
                    <h3 class="font-bold text-zinc-900">Tabel Referensi Random Index (RI) Saaty</h3>
                    <span class="font-mono text-[11px] font-semibold text-[#c2410c]">n = {{ $n }} → RI = {{ number_format($ahp['ri'], 2, ',', '.') }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full border-collapse text-center font-mono text-[11px] tabular-nums">
                        <thead>
                            <tr class="bg-zinc-100 text-zinc-500">
                                <th class="border border-zinc-200 px-2.5 py-1.5 text-left">n</th>
                                @foreach ($riTable as $idx => $riVal)
                                    <th class="border border-zinc-200 px-2 py-1.5 {{ $idx === $n ? 'bg-[#c2410c] font-bold text-white' : '' }}">{{ $idx }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="border border-zinc-200 bg-zinc-50 px-2.5 py-1.5 text-left font-semibold text-zinc-700">RI</td>
                                @foreach ($riTable as $idx => $riVal)
                                    <td class="border border-zinc-200 px-2 py-1.5 {{ $idx === $n ? 'bg-orange-50 font-bold text-[#9a3412]' : 'text-zinc-600' }}">
                                        {{ number_format($riVal, 2, ',', '.') }}
                                    </td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </details>
@endif
@endsection
