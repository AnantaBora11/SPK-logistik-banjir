@extends('layouts.app')

@section('title', 'Skala Konversi 1–5')
@section('page_title', 'Standar Konversi Skala 1–5 (SOP)')
@section('page_subtitle', 'Aturan penyeragaman angka riil lapangan menjadi skala 1–5 untuk ' . $kriterias->where('is_active', true)->count() . ' kriteria aktif')

@section('content')
@php
    $kriteriasAktif = $kriterias->where('is_active', true)->values();
@endphp

{{-- Unified Single-Row Filter & Action Bar --}}
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div data-async-region="subkriteria-filters" class="flex flex-wrap items-center gap-1.5">
        <a href="{{ route('sub-kriteria.index') }}"
           data-async-link
           data-async-targets="subkriteria-filters,subkriteria-actions,subkriteria-simulator,subkriteria-list"
           class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ ! $selectedKriteriaId ? 'bg-zinc-900 text-white' : 'border border-zinc-200 bg-white text-zinc-600 hover:bg-zinc-50 hover:text-zinc-950' }}">
            Semua ({{ $kriterias->count() }})
        </a>
        @foreach ($kriterias as $k)
            <a href="{{ route('sub-kriteria.index', ['kriteria_id' => $k->id]) }}"
               data-async-link
               data-async-targets="subkriteria-filters,subkriteria-actions,subkriteria-simulator,subkriteria-list"
               class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 font-mono text-xs font-semibold transition {{ $selectedKriteriaId === $k->id ? 'bg-zinc-900 text-white' : 'border border-zinc-200 bg-white text-zinc-600 hover:bg-zinc-50 hover:text-zinc-950' }}">
                <span>{{ $k->kode }}</span>
                <span class="text-[10px] opacity-70">{{ $k->subKriterias->count() }}/5</span>
            </a>
        @endforeach
    </div>

    <div data-async-region="subkriteria-actions" class="flex items-center gap-2">
        <a href="{{ route('sub-kriteria.create', $selectedKriteriaId ? ['kriteria_id' => $selectedKriteriaId] : []) }}"
           class="inline-flex items-center gap-1.5 rounded-lg bg-[#c2410c] px-4 py-2 text-xs font-semibold text-white hover:bg-[#9a3412]">
            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
            <span>Tambah Baris</span>
        </a>

        <div class="relative" data-dropdown>
            <button type="button" data-dropdown-trigger aria-label="Opsi skala"
                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-zinc-200 bg-white text-zinc-500 hover:bg-zinc-100 hover:text-zinc-950">
                <i data-lucide="more-horizontal" class="h-4 w-4"></i>
            </button>
            <div data-dropdown-menu
                 class="hidden absolute right-0 z-30 mt-1.5 w-48 overflow-hidden rounded-xl border border-zinc-200 bg-white p-1 shadow-xl shadow-zinc-950/10">
                <form action="{{ route('sub-kriteria.reset') }}" method="POST"
                      onsubmit="return confirm('Reset seluruh aturan Skala 1–5 (C1–C4) ke standar BNPB?')">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-semibold text-red-600 hover:bg-red-50">
                        <i data-lucide="rotate-ccw" class="h-3.5 w-3.5"></i>
                        <span>Reset Standar BNPB</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Collapsible Field-to-Scale Simulator (Quiet until needed; auto-opens when simulating!) --}}
<div data-async-region="subkriteria-simulator" class="mb-6">
@if ($kriteriasAktif->isNotEmpty())
    <details class="surface group overflow-hidden" @if (! empty($simInput)) open @endif>
        <summary class="flex cursor-pointer list-none items-center justify-between px-5 py-3.5 text-xs font-bold text-zinc-800 transition hover:bg-zinc-50">
            <span class="flex items-center gap-2">
                <span>Simulator Uji Konversi Data Lapangan → Skala 1–5</span>
                <span class="font-mono text-[10px] font-medium text-zinc-400">({{ $kriteriasAktif->count() }} Kriteria aktif)</span>
            </span>
            <i data-lucide="chevron-down" class="h-4 w-4 text-zinc-400 transition-transform group-open:rotate-180"></i>
        </summary>

        <div class="border-t border-zinc-100 p-5">
            @php
                $byCode = $kriteriasAktif->keyBy('kode');
                $presetKamal = [];
                $presetMelayu = [];
                if (isset($byCode['C1'])) { $presetKamal[$byCode['C1']->id] = 166; $presetMelayu[$byCode['C1']->id] = 293; }
                if (isset($byCode['C2'])) { $presetKamal[$byCode['C2']->id] = 28; $presetMelayu[$byCode['C2']->id] = 77.8; }
                if (isset($byCode['C3'])) { $presetKamal[$byCode['C3']->id] = 0.52; $presetMelayu[$byCode['C3']->id] = 0.99; }
                if (isset($byCode['C4'])) { $presetKamal[$byCode['C4']->id] = 106; $presetMelayu[$byCode['C4']->id] = 44; }
            @endphp

            @if (count($presetKamal) === 4)
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs text-zinc-500">
                    <span>Masukkan angka lapangan atau klik contoh data riil:</span>
                    <div class="flex flex-wrap gap-1.5">
                        <a href="{{ route('sub-kriteria.index', array_filter(['kriteria_id' => $selectedKriteriaId, 'sim' => $presetMelayu])) }}"
                           data-async-link data-async-targets="subkriteria-simulator"
                           class="rounded-md border border-zinc-200 bg-zinc-50 px-2.5 py-1 text-[11px] font-semibold text-zinc-700 hover:bg-zinc-100">
                            Contoh: Kampung Melayu
                        </a>
                        <a href="{{ route('sub-kriteria.index', array_filter(['kriteria_id' => $selectedKriteriaId, 'sim' => $presetKamal])) }}"
                           data-async-link data-async-targets="subkriteria-simulator"
                           class="rounded-md border border-zinc-200 bg-zinc-50 px-2.5 py-1 text-[11px] font-semibold text-zinc-700 hover:bg-zinc-100">
                            Contoh: Kel. Kamal
                        </a>
                    </div>
                </div>
            @endif

            <form action="{{ route('sub-kriteria.index') }}" method="GET"
                  data-async-form data-async-targets="subkriteria-simulator"
                  class="space-y-3">
                @if ($selectedKriteriaId)
                    <input type="hidden" name="kriteria_id" value="{{ $selectedKriteriaId }}">
                @endif
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($kriteriasAktif as $k)
                        @php $res = $simResults[$k->id] ?? null; @endphp
                        <div>
                            <label class="mb-1 flex items-center justify-between text-[11px] font-bold text-zinc-800">
                                <span class="truncate pr-1" title="{{ $k->nama }}">{{ $k->kode }} · {{ $k->satuan }}</span>
                                <span class="shrink-0 font-mono text-[10px] {{ $k->sifat === 'benefit' ? 'text-emerald-700' : 'text-orange-700' }}">
                                    {{ $k->sifat === 'benefit' ? '↑MAX' : '↓MIN' }}
                                </span>
                            </label>
                            <input type="number" step="0.01" name="sim[{{ $k->id }}]"
                                   value="{{ $simInput[$k->id] ?? '' }}"
                                   placeholder="Angka {{ $k->satuan }}..."
                                   class="w-full rounded-md border border-zinc-200 bg-white px-2.5 py-1.5 font-mono text-xs font-semibold tabular-nums focus:border-zinc-900 focus:outline-none">
                            @if ($res)
                                @if ($res['matched'])
                                    <div class="mt-1.5 flex items-center justify-between font-mono text-[11px] font-bold text-emerald-700">
                                        <span>→ SKALA {{ $res['matched']->nilai_skala }}</span>
                                        <span class="truncate pl-2 font-sans font-normal text-zinc-500">{{ $res['matched']->label }}</span>
                                    </div>
                                @else
                                    <div class="mt-1.5 text-[11px] font-semibold text-red-600">Di luar rentang!</div>
                                @endif
                            @endif
                        </div>
                    @endforeach
                </div>
                <div class="flex justify-end pt-1">
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-zinc-900 px-4 py-2 text-xs font-semibold text-white hover:bg-zinc-800">
                        <i data-lucide="play" class="h-3.5 w-3.5"></i>
                        <span>Uji Konversi ({{ $kriteriasAktif->count() }} Kriteria)</span>
                    </button>
                </div>
            </form>
        </div>
    </details>
@endif
</div>

{{-- PRIMARY FOCUS: Criteria Scale Spectrum + Crisp Tables --}}
<div data-async-region="subkriteria-list" class="space-y-6">
    @foreach ($filteredKriterias as $k)
        <section class="surface overflow-hidden">
            <div class="border-b border-zinc-100 p-5">
                <div class="mb-3.5 flex flex-wrap items-center justify-between gap-2">
                    <div class="text-[11px] text-zinc-400">Rentang konversi angka riil → skala 1–5</div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('sub-kriteria.bulk-edit', $k) }}"
                           class="rounded-lg bg-zinc-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#c2410c]">
                            Edit Massal 1–5
                        </a>
                        <div class="relative" data-dropdown>
                            <button type="button" data-dropdown-trigger aria-label="Opsi skala {{ $k->kode }}"
                                    class="flex h-7 w-7 items-center justify-center rounded-md border border-zinc-200 bg-white text-zinc-500 hover:bg-zinc-100 hover:text-zinc-950">
                                <i data-lucide="more-horizontal" class="h-4 w-4"></i>
                            </button>
                            <div data-dropdown-menu
                                 class="hidden absolute right-0 z-30 mt-1 w-48 overflow-hidden rounded-xl border border-zinc-200 bg-white p-1 shadow-xl shadow-zinc-950/10">
                                <a href="{{ route('sub-kriteria.create', ['kriteria_id' => $k->id]) }}"
                                   class="block rounded-lg px-3 py-1.5 text-xs font-medium text-zinc-700 hover:bg-zinc-50 hover:text-zinc-950">
                                    + Tambah 1 Baris
                                </a>
                                @if ($k->subKriterias->count() < 5)
                                    <form action="{{ route('sub-kriteria.generate-template', $k) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="w-full rounded-lg px-3 py-1.5 text-left text-xs font-semibold text-[#c2410c] hover:bg-orange-50">
                                            Generate Template 1–5
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <x-scale-spectrum :kriteria="$k" />
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-100 text-xs">
                    <thead class="bg-zinc-50/70 text-left font-mono text-[10px] font-semibold text-zinc-400 uppercase">
                        <tr>
                            <th class="px-5 py-2.5">Skala</th>
                            <th class="px-4 py-2.5">Kategori</th>
                            <th class="px-4 py-2.5">Rentang Lapangan</th>
                            <th class="px-4 py-2.5">Catatan</th>
                            <th class="px-5 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 bg-white">
                        @forelse ($k->subKriterias as $sub)
                            <tr class="hover:bg-zinc-50/70">
                                <td class="px-5 py-2.5 font-mono font-bold text-zinc-950">S{{ $sub->nilai_skala }}</td>
                                <td class="px-4 py-2.5 font-semibold text-zinc-900">{{ $sub->label }}</td>
                                <td class="px-4 py-2.5 font-mono font-bold text-zinc-900 tabular-nums">{{ $sub->rentang_format }}</td>
                                <td class="px-4 py-2.5 text-zinc-500">{{ $sub->keterangan ?: '—' }}</td>
                                <td class="px-5 py-2.5 text-right">
                                    <div class="inline-flex items-center gap-3">
                                        <a href="{{ route('sub-kriteria.edit', $sub) }}" class="font-semibold text-zinc-700 hover:text-[#c2410c]">Edit</a>
                                        <form action="{{ route('sub-kriteria.destroy', $sub) }}" method="POST"
                                              onsubmit="return confirm('Hapus Skala {{ $sub->nilai_skala }} ({{ $sub->label }}) dari {{ $k->kode }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="font-semibold text-zinc-400 hover:text-red-600">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-6 text-center text-zinc-400">
                                    Belum ada rentang skala untuk {{ $k->kode }}. Gunakan tombol <strong>⋯ → Generate Template 1–5</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
</div>
@endsection
