@extends('layouts.app')

@section('title', 'Edit Massal Skala 1–5 · ' . $kriteria->kode)
@section('page_title', 'Edit Massal Skala 1–5 · ' . $kriteria->kode . ' (' . $kriteria->nama . ')')
@section('page_subtitle', 'Sesuaikan seluruh 5 rentang skala dalam satu tabel lalu simpan sekaligus')

@section('content')
<div class="mx-auto max-w-5xl">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('sub-kriteria.index', ['kriteria_id' => $kriteria->id]) }}"
           class="text-xs font-semibold text-zinc-600 hover:text-zinc-950">← Kembali ke Skala Konversi 1–5</a>
        <div class="flex items-center gap-2 font-mono text-xs">
            <span class="rounded bg-zinc-900 px-2 py-0.5 font-bold text-white">{{ $kriteria->kode }}</span>
            <span class="font-semibold {{ $kriteria->sifat === 'benefit' ? 'text-emerald-700' : 'text-orange-700' }}">
                {{ $kriteria->sifat === 'benefit' ? '↑ BENEFIT (5 = Darurat)' : '↓ COST (1 = Darurat)' }}
            </span>
            <span class="text-zinc-400">· Satuan: {{ $kriteria->satuan }}</span>
        </div>
    </div>

    <div class="surface overflow-hidden">
        <form action="{{ route('sub-kriteria.bulk-update', $kriteria) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200 text-xs">
                    <thead class="bg-zinc-50 text-left font-mono text-[10px] font-semibold text-zinc-500 uppercase">
                        <tr>
                            <th class="px-4 py-3">Skala</th>
                            <th class="px-3 py-3">Label Kategori</th>
                            <th class="px-3 py-3">Operator</th>
                            <th class="px-3 py-3">Min ({{ $kriteria->satuan }})</th>
                            <th class="px-3 py-3">Max ({{ $kriteria->satuan }})</th>
                            <th class="px-3 py-3">Warna</th>
                            <th class="px-3 py-3">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 bg-white">
                        @foreach ($rows as $sk => $row)
                            @php
                                $isPriority = ($kriteria->sifat === 'benefit' && $sk === 5) || ($kriteria->sifat === 'cost' && $sk === 1);
                            @endphp
                            <tr class="{{ $isPriority ? 'bg-red-50/40' : '' }}">
                                <td class="px-4 py-3">
                                    <input type="hidden" name="rows[{{ $sk }}][nilai_skala]" value="{{ $sk }}">
                                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-md font-mono text-xs font-bold {{ $isPriority ? 'bg-red-600 text-white' : 'bg-zinc-900 text-white' }}">{{ $sk }}</span>
                                </td>
                                <td class="px-3 py-2.5">
                                    <input type="text" required maxlength="120"
                                           name="rows[{{ $sk }}][label]"
                                           value="{{ old("rows.{$sk}.label", $row['label']) }}"
                                           class="w-full min-w-36 rounded-md border border-zinc-300 px-2.5 py-1.5 text-xs focus:border-zinc-900 focus:outline-none">
                                </td>
                                <td class="px-3 py-2.5">
                                    <select name="rows[{{ $sk }}][operator]"
                                            class="rounded-md border border-zinc-300 bg-white px-2 py-1.5 text-xs focus:border-zinc-900 focus:outline-none">
                                        @foreach (['lt' => '< Max', 'lte' => '≤ Max', 'between' => 'Min ≤ x ≤ Max', 'gt_lte' => 'Min < x ≤ Max', 'gte' => '≥ Min', 'gt' => '> Min'] as $opK => $opL)
                                            <option value="{{ $opK }}" @selected(old("rows.{$sk}.operator", $row['operator']) === $opK)>{{ $opL }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-3 py-2.5">
                                    <input type="number" step="0.01"
                                           name="rows[{{ $sk }}][batas_bawah]"
                                           value="{{ old("rows.{$sk}.batas_bawah", $row['batas_bawah'] !== null ? rtrim(rtrim(number_format((float) $row['batas_bawah'], 4, '.', ''), '0'), '.') : '') }}"
                                           placeholder="-"
                                           class="w-24 rounded-md border border-zinc-300 px-2.5 py-1.5 font-mono text-xs font-semibold tabular-nums focus:border-zinc-900 focus:outline-none">
                                </td>
                                <td class="px-3 py-2.5">
                                    <input type="number" step="0.01"
                                           name="rows[{{ $sk }}][batas_atas]"
                                           value="{{ old("rows.{$sk}.batas_atas", $row['batas_atas'] !== null ? rtrim(rtrim(number_format((float) $row['batas_atas'], 4, '.', ''), '0'), '.') : '') }}"
                                           placeholder="-"
                                           class="w-24 rounded-md border border-zinc-300 px-2.5 py-1.5 font-mono text-xs font-semibold tabular-nums focus:border-zinc-900 focus:outline-none">
                                </td>
                                <td class="px-3 py-2.5">
                                    <select name="rows[{{ $sk }}][warna]"
                                            class="rounded-md border border-zinc-300 bg-white px-2 py-1.5 text-xs focus:border-zinc-900 focus:outline-none">
                                        @foreach (['emerald' => 'Hijau', 'sky' => 'Biru', 'amber' => 'Kuning', 'orange' => 'Oranye', 'rose' => 'Merah', 'slate' => 'Abu'] as $wK => $wL)
                                            <option value="{{ $wK }}" @selected(old("rows.{$sk}.warna", $row['warna']) === $wK)>{{ $wL }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-3 py-2.5">
                                    <input type="text" maxlength="150"
                                           name="rows[{{ $sk }}][keterangan]"
                                           value="{{ old("rows.{$sk}.keterangan", $row['keterangan']) }}"
                                           placeholder="Opsional"
                                           class="w-full min-w-32 rounded-md border border-zinc-300 px-2.5 py-1.5 text-xs focus:border-zinc-900 focus:outline-none">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-zinc-200 bg-zinc-50 px-5 py-3.5">
                <a href="{{ route('sub-kriteria.index', ['kriteria_id' => $kriteria->id]) }}"
                   class="rounded-lg border border-zinc-200 bg-white px-4 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-100">Batal</a>
                <button type="submit" class="rounded-lg bg-[#c2410c] px-5 py-2 text-xs font-semibold text-white hover:bg-[#9a3412]">
                    Simpan Semua Skala 1–5 ({{ $kriteria->kode }})
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
