@extends('layouts.app')

@section('title', $isEdit ? 'Edit Kriteria ' . $kriteria->kode : 'Tambah Kriteria Baru')
@section('page_title', $isEdit ? 'Edit Kriteria · ' . $kriteria->kode : 'Tambah Kriteria Baru (Aktif: ' . $activeCount . '/15)')
@section('page_subtitle', 'Tambahkan kriteria ke-5, ke-6, dst. — matriks AHP dan template skala 1–5 langsung dibuat otomatis')

@section('content')
<div class="mx-auto max-w-4xl">
    <div class="mb-4 flex items-center justify-between">
        <a href="{{ route('kriteria.index') }}" class="text-xs font-semibold text-zinc-600 hover:text-zinc-950">← Kembali ke Master Kriteria</a>
        <span class="font-mono text-[11px] text-zinc-500">Slot kriteria: {{ $activeCount }}/15</span>
    </div>

    @if (! $isEdit && ! empty($quickPresets))
        <div class="surface mb-5 p-4">
            <div class="mb-2 font-mono text-[10px] font-semibold tracking-wider text-zinc-500 uppercase">
                Isi Cepat Contoh Kriteria Tambahan (Bisa Diedit Bebas)
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach ($quickPresets as $preset)
                    <button type="button"
                            data-kriteria-preset='@json($preset)'
                            class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-1.5 text-xs font-semibold text-zinc-800 transition hover:border-[#c2410c] hover:bg-orange-50">
                        <span>+ {{ $preset['nama'] }}</span>
                        <span class="font-mono text-[10px] font-bold uppercase {{ $preset['sifat'] === 'benefit' ? 'text-emerald-700' : 'text-orange-700' }}">
                            {{ $preset['sifat'] === 'benefit' ? '↑Max' : '↓Min' }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    <div class="surface p-6">
        <form action="{{ $isEdit ? route('kriteria.update', $kriteria) : route('kriteria.store') }}" method="POST" class="space-y-5">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="kode" class="mb-1 block text-xs font-semibold text-zinc-700">Kode Kriteria *</label>
                    <input type="text" id="kode" name="kode" required maxlength="16"
                           value="{{ old('kode', $kriteria->kode) }}"
                           placeholder="C5"
                           class="w-full rounded-lg border border-zinc-300 px-3 py-2 font-mono text-sm font-bold uppercase focus:border-zinc-900 focus:outline-none">
                </div>
                <div>
                    <label for="sifat" class="mb-1 block text-xs font-semibold text-zinc-700">Arah / Sifat *</label>
                    <select id="sifat" name="sifat" required
                            class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm focus:border-zinc-900 focus:outline-none">
                        <option value="benefit" @selected(old('sifat', $kriteria->sifat) === 'benefit')>↑ Benefit (Max — Makin besar makin darurat)</option>
                        <option value="cost" @selected(old('sifat', $kriteria->sifat) === 'cost')>↓ Cost (Min — Makin kecil makin darurat)</option>
                    </select>
                </div>
                <div>
                    <label for="urutan" class="mb-1 block text-xs font-semibold text-zinc-700">Urutan *</label>
                    <input type="number" id="urutan" name="urutan" required min="1" max="99"
                           value="{{ old('urutan', $kriteria->urutan) }}"
                           class="w-full rounded-lg border border-zinc-300 px-3 py-2 font-mono text-sm tabular-nums focus:border-zinc-900 focus:outline-none">
                </div>
            </div>

            <div>
                <label for="nama" class="mb-1 block text-xs font-semibold text-zinc-700">Nama Kriteria *</label>
                <input type="text" id="nama" name="nama" required maxlength="150"
                       value="{{ old('nama', $kriteria->nama) }}"
                       placeholder="Contoh: Ketersediaan Air Bersih Posko"
                       class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-zinc-900 focus:outline-none">
            </div>

            <div>
                <label for="satuan" class="mb-1 block text-xs font-semibold text-zinc-700">Satuan Nilai Lapangan *</label>
                <input type="text" id="satuan" name="satuan" required maxlength="40"
                       value="{{ old('satuan', $kriteria->satuan) }}"
                       placeholder="jiwa, %, hari, menit, liter/jiwa"
                       class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-zinc-900 focus:outline-none">
                <p class="mt-1 text-[11px] text-zinc-500">Bobot kriteria (EVN Eksak) dihitung otomatis setelah Anda mengatur perbandingannya di menu <strong>Pembobotan AHP</strong>.</p>
            </div>

            <div>
                <label for="regulasi_acuan" class="mb-1 block text-xs font-semibold text-zinc-700">Regulasi / Acuan BNPB</label>
                <input type="text" id="regulasi_acuan" name="regulasi_acuan" maxlength="255"
                       value="{{ old('regulasi_acuan', $kriteria->regulasi_acuan) }}"
                       placeholder="Contoh: Perka BNPB No. 7/2008"
                       class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-zinc-900 focus:outline-none">
            </div>

            <div>
                <label for="deskripsi" class="mb-1 block text-xs font-semibold text-zinc-700">Deskripsi Pengukuran</label>
                <textarea id="deskripsi" name="deskripsi" rows="2" maxlength="1000"
                          class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-zinc-900 focus:outline-none">{{ old('deskripsi', $kriteria->deskripsi) }}</textarea>
            </div>

            <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-xs font-medium text-zinc-700">
                <input type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $kriteria->is_active)) class="h-4 w-4 rounded border-zinc-300">
                <span>Aktifkan kriteria ini dalam Matriks AHP &amp; ARAS</span>
            </label>

            @if (! $isEdit)
                @php
                    $scaleMode = old('scale_mode', 'auto');
                    $defaultCustomRows = [
                        1 => ['label' => 'Sangat Rendah / Kritis', 'operator' => 'lte', 'batas_bawah' => '', 'batas_atas' => 20, 'warna' => 'emerald'],
                        2 => ['label' => 'Rendah / Menipis', 'operator' => 'gt_lte', 'batas_bawah' => 20, 'batas_atas' => 40, 'warna' => 'sky'],
                        3 => ['label' => 'Sedang', 'operator' => 'gt_lte', 'batas_bawah' => 40, 'batas_atas' => 60, 'warna' => 'amber'],
                        4 => ['label' => 'Tinggi / Cukup Aman', 'operator' => 'gt_lte', 'batas_bawah' => 60, 'batas_atas' => 80, 'warna' => 'orange'],
                        5 => ['label' => 'Sangat Tinggi / Aman', 'operator' => 'gt', 'batas_bawah' => 80, 'batas_atas' => '', 'warna' => 'rose'],
                    ];
                @endphp
                <div class="rounded-xl border border-zinc-200 bg-zinc-50/70 p-4">
                    <div class="mb-2.5 font-mono text-[11px] font-bold text-zinc-800 uppercase">Skala Konversi 1–5 Awal</div>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                        <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-zinc-200 bg-white p-3 text-xs">
                            <input type="radio" name="scale_mode" value="auto" data-scale-mode-radio @checked($scaleMode === 'auto') class="mt-0.5">
                            <span>
                                <strong class="block text-zinc-900">Template Otomatis</strong>
                                <span class="text-[11px] text-zinc-500">Buat 5 skala standar sesuai Benefit/Cost.</span>
                            </span>
                        </label>
                        <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-zinc-200 bg-white p-3 text-xs">
                            <input type="radio" name="scale_mode" value="custom" data-scale-mode-radio @checked($scaleMode === 'custom') class="mt-0.5">
                            <span>
                                <strong class="block text-zinc-900">Isi Manual Sekarang</strong>
                                <span class="text-[11px] text-zinc-500">Ketik batas 1–5 langsung di bawah.</span>
                            </span>
                        </label>
                        <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-zinc-200 bg-white p-3 text-xs">
                            <input type="radio" name="scale_mode" value="none" data-scale-mode-radio @checked($scaleMode === 'none') class="mt-0.5">
                            <span>
                                <strong class="block text-zinc-900">Isi Nanti</strong>
                                <span class="text-[11px] text-zinc-500">Atur belakangan di menu Skala 1–5.</span>
                            </span>
                        </label>
                    </div>

                    <div id="custom-scales-panel" class="mt-3 {{ $scaleMode === 'custom' ? '' : 'hidden' }} overflow-x-auto rounded-lg border border-zinc-200 bg-white">
                        <table class="min-w-full divide-y divide-zinc-200 text-xs">
                            <thead class="bg-zinc-50 text-left font-mono text-[10px] font-semibold text-zinc-500 uppercase">
                                <tr>
                                    <th class="px-3 py-2">Skala</th>
                                    <th class="px-2 py-2">Label</th>
                                    <th class="px-2 py-2">Operator</th>
                                    <th class="px-2 py-2">Min</th>
                                    <th class="px-2 py-2">Max</th>
                                    <th class="px-2 py-2">Warna</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100">
                                @foreach ($defaultCustomRows as $sk => $def)
                                    <tr>
                                        <td class="px-3 py-2 font-mono font-bold text-zinc-900">
                                            <input type="hidden" name="scales[{{ $sk }}][nilai_skala]" value="{{ $sk }}">
                                            {{ $sk }}
                                        </td>
                                        <td class="px-2 py-1.5">
                                            <input type="text" name="scales[{{ $sk }}][label]" value="{{ old("scales.{$sk}.label", $def['label']) }}"
                                                   class="w-full min-w-36 rounded border border-zinc-300 px-2 py-1 text-xs">
                                        </td>
                                        <td class="px-2 py-1.5">
                                            <select name="scales[{{ $sk }}][operator]" class="rounded border border-zinc-300 bg-white px-2 py-1 text-xs">
                                                @foreach (['lt' => '< Max', 'lte' => '≤ Max', 'between' => 'Min–Max', 'gt_lte' => '> Min s.d. ≤ Max', 'gte' => '≥ Min', 'gt' => '> Min'] as $opK => $opL)
                                                    <option value="{{ $opK }}" @selected(old("scales.{$sk}.operator", $def['operator']) === $opK)>{{ $opL }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="px-2 py-1.5">
                                            <input type="number" step="0.01" name="scales[{{ $sk }}][batas_bawah]" value="{{ old("scales.{$sk}.batas_bawah", $def['batas_bawah']) }}"
                                                   placeholder="-" class="w-20 rounded border border-zinc-300 px-2 py-1 font-mono text-xs tabular-nums">
                                        </td>
                                        <td class="px-2 py-1.5">
                                            <input type="number" step="0.01" name="scales[{{ $sk }}][batas_atas]" value="{{ old("scales.{$sk}.batas_atas", $def['batas_atas']) }}"
                                                   placeholder="-" class="w-20 rounded border border-zinc-300 px-2 py-1 font-mono text-xs tabular-nums">
                                        </td>
                                        <td class="px-2 py-1.5">
                                            <select name="scales[{{ $sk }}][warna]" class="rounded border border-zinc-300 bg-white px-2 py-1 text-xs">
                                                @foreach (['emerald' => 'Hijau', 'sky' => 'Biru', 'amber' => 'Kuning', 'orange' => 'Oranye', 'rose' => 'Merah', 'slate' => 'Abu'] as $wK => $wL)
                                                    <option value="{{ $wK }}" @selected(old("scales.{$sk}.warna", $def['warna']) === $wK)>{{ $wL }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-zinc-100 pt-4">
                <a href="{{ route('kriteria.index') }}" class="rounded-lg border border-zinc-200 px-4 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-50">Batal</a>
                <button type="submit" name="after_save" value="list"
                        class="rounded-lg bg-zinc-900 px-4 py-2 text-xs font-semibold text-white hover:bg-zinc-800">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Kriteria' }}
                </button>
                @if (! $isEdit)
                    <button type="submit" name="after_save" value="ahp"
                            class="rounded-lg bg-[#c2410c] px-4 py-2 text-xs font-semibold text-white hover:bg-[#9a3412]">
                        Simpan &amp; Atur Pembobotan AHP →
                    </button>
                @endif
            </div>
        </form>
    </div>
</div>
@endsection
