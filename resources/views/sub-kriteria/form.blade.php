@extends('layouts.app')

@section('title', $isEdit ? 'Edit Skala Konversi' : 'Tambah Skala Konversi')
@section('page_title', $isEdit ? 'Edit 1 Baris Skala Konversi' : 'Tambah 1 Baris Skala Konversi (1–5)')
@section('page_subtitle', 'Atur batas numerik lapangan dan nilai skala ARAS hasil konversinya')

@section('content')
<div class="mx-auto max-w-3xl">
    <div class="mb-4">
        <a href="{{ route('sub-kriteria.index', ['kriteria_id' => $subKriteria->kriteria_id]) }}"
           class="text-xs font-semibold text-zinc-600 hover:text-zinc-950">← Kembali ke Skala Konversi 1–5</a>
    </div>

    <div class="surface p-6">
        <form action="{{ $isEdit ? route('sub-kriteria.update', $subKriteria) : route('sub-kriteria.store') }}" method="POST" class="space-y-5">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="kriteria_id" class="mb-1 block text-xs font-semibold text-zinc-700">Kriteria *</label>
                    <select id="kriteria_id" name="kriteria_id" required
                            class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm focus:border-zinc-900 focus:outline-none">
                        @foreach ($kriterias as $k)
                            <option value="{{ $k->id }}" @selected((int) old('kriteria_id', $subKriteria->kriteria_id) === $k->id)>
                                {{ $k->kode }} — {{ $k->nama }} ({{ $k->label_sifat }}, {{ $k->satuan }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="nilai_skala" class="mb-1 block text-xs font-semibold text-zinc-700">Nilai Skala ARAS (1–5) *</label>
                    <select id="nilai_skala" name="nilai_skala" required
                            class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 font-mono text-sm font-bold focus:border-zinc-900 focus:outline-none">
                        @for ($s = 1; $s <= 5; $s++)
                            <option value="{{ $s }}" @selected((int) old('nilai_skala', $subKriteria->nilai_skala) === $s)>Skala {{ $s }}</option>
                        @endfor
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="label" class="mb-1 block text-xs font-semibold text-zinc-700">Label Kategori *</label>
                    <input type="text" id="label" name="label" required maxlength="120"
                           value="{{ old('label', $subKriteria->label) }}"
                           class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-zinc-900 focus:outline-none">
                </div>
                <div>
                    <label for="warna" class="mb-1 block text-xs font-semibold text-zinc-700">Warna Indikator *</label>
                    <select id="warna" name="warna" required
                            class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm focus:border-zinc-900 focus:outline-none">
                        @foreach (['emerald' => 'Hijau (Aman / Ringan)', 'sky' => 'Biru (Sedikit / Cepat)', 'amber' => 'Kuning (Sedang)', 'orange' => 'Oranye (Tinggi / Menipis)', 'rose' => 'Merah (Sangat Darurat / Kritis)', 'slate' => 'Abu Netral'] as $wVal => $wLbl)
                            <option value="{{ $wVal }}" @selected(old('warna', $subKriteria->warna) === $wVal)>{{ $wLbl }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="sub-operator-select" class="mb-1 block text-xs font-semibold text-zinc-700">Operator Rentang Logika *</label>
                <select id="sub-operator-select" name="operator" required
                        class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm focus:border-zinc-900 focus:outline-none">
                    @foreach ($operatorOptions as $opKey => $opLabel)
                        <option value="{{ $opKey }}" @selected(old('operator', $subKriteria->operator) === $opKey)>{{ $opLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div id="wrap-batas-bawah">
                    <label for="batas_bawah" class="mb-1 block text-xs font-semibold text-zinc-700">Batas Bawah (Min)</label>
                    <input type="number" id="batas_bawah" name="batas_bawah" step="0.01"
                           value="{{ old('batas_bawah', $subKriteria->batas_bawah !== null ? rtrim(rtrim(number_format($subKriteria->batas_bawah, 4, '.', ''), '0'), '.') : '') }}"
                           class="w-full rounded-lg border border-zinc-300 px-3 py-2 font-mono text-sm tabular-nums focus:border-zinc-900 focus:outline-none">
                </div>
                <div id="wrap-batas-atas">
                    <label for="batas_atas" class="mb-1 block text-xs font-semibold text-zinc-700">Batas Atas (Max)</label>
                    <input type="number" id="batas_atas" name="batas_atas" step="0.01"
                           value="{{ old('batas_atas', $subKriteria->batas_atas !== null ? rtrim(rtrim(number_format($subKriteria->batas_atas, 4, '.', ''), '0'), '.') : '') }}"
                           class="w-full rounded-lg border border-zinc-300 px-3 py-2 font-mono text-sm tabular-nums focus:border-zinc-900 focus:outline-none">
                </div>
            </div>

            <div>
                <label for="keterangan" class="mb-1 block text-xs font-semibold text-zinc-700">Catatan Tambahan</label>
                <input type="text" id="keterangan" name="keterangan" maxlength="150"
                       value="{{ old('keterangan', $subKriteria->keterangan) }}"
                       class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-zinc-900 focus:outline-none">
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-zinc-100 pt-4">
                <a href="{{ route('sub-kriteria.index', ['kriteria_id' => $subKriteria->kriteria_id]) }}"
                   class="rounded-lg border border-zinc-200 px-4 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-50">Batal</a>
                <button type="submit" class="rounded-lg bg-zinc-900 px-5 py-2 text-xs font-semibold text-white hover:bg-zinc-800">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Skala' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
